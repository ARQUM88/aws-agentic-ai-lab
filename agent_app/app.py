import os
import json
import subprocess
from datetime import datetime
from flask import Flask, request, jsonify
import mysql.connector
from dotenv import load_dotenv
from groq import Groq

load_dotenv()

app = Flask(__name__)
client = Groq(api_key=os.getenv("GROQ_API_KEY"))
MODEL = "openai/gpt-oss-120b"

def get_db_connection():
    return mysql.connector.connect(
        host=os.getenv("DB_HOST"),
        user=os.getenv("DB_USER"),
        password=os.getenv("DB_PASS"),
        database=os.getenv("DB_NAME")
    )

# Tool 1: Query latest reviews from MySQL
def get_latest_reviews(limit: int = 5) -> str:
    conn = get_db_connection()
    cursor = conn.cursor(dictionary=True)
    cursor.execute(
        "SELECT name, review, comment, created_at FROM comments ORDER BY created_at DESC LIMIT %s",
        (limit,)
    )
    rows = cursor.fetchall()
    cursor.close()
    conn.close()
    if not rows:
        return "No reviews found in the database yet."
    return "\n".join(
        [f"{r['name']} ({r['review']}/5): {r['comment']}" for r in rows]
    )

# Tool 2: Check basic Linux server status
def get_server_status() -> str:
    now = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    uptime = subprocess.getoutput("uptime -p")
    disk = subprocess.getoutput("df -h / | tail -n 1")
    return f"Time: {now}\nUptime: {uptime}\nDisk (/): {disk}"

def log_interaction(user_prompt: str, tool_used: str, response_text: str):
    conn = get_db_connection()
    cursor = conn.cursor()
    cursor.execute(
        "INSERT INTO agent_logs (user_prompt, tool_used, agent_response) VALUES (%s, %s, %s)",
        (user_prompt, tool_used, response_text)
    )
    conn.commit()
    cursor.close()
    conn.close()

TOOLS = [
    {
        "type": "function",
        "function": {
            "name": "get_latest_reviews",
            "description": "Fetch the latest user reviews and comments from the cloud_app MySQL database.",
            "parameters": {
                "type": "object",
                "properties": {
                    "limit": {
                        "type": "integer",
                        "description": "Number of recent reviews to retrieve (default 5)."
                    }
                },
                "required": []
            }
        }
    },
    {
        "type": "function",
        "function": {
            "name": "get_server_status",
            "description": "Return the current EC2 server time, uptime, and disk usage.",
            "parameters": {
                "type": "object",
                "properties": {},
                "required": []
            }
        }
    }
]

AVAILABLE_FUNCTIONS = {
    "get_latest_reviews": get_latest_reviews,
    "get_server_status": get_server_status,
}

@app.route("/ask", methods=["POST"])
def ask():
    data = request.get_json() or {}
    prompt = data.get("prompt", "").strip()
    if not prompt:
        return jsonify({"error": "Prompt is required."}), 400

    messages = [
        {
            "role": "system",
            "content": (
                "You are a helpful cloud administration AI agent hosted on an AWS EC2 Ubuntu server. "
                "Use the provided tools whenever the user asks about reviews/comments or server status."
            ),
        },
        {"role": "user", "content": prompt},
    ]

    try:
        response = client.chat.completions.create(
            model=MODEL,
            messages=messages,
            tools=TOOLS,
            tool_choice="auto",
        )

        response_message = response.choices[0].message
        tool_calls = response_message.tool_calls
        tools_used = []

        if tool_calls:
            messages.append(response_message)
            for tool_call in tool_calls:
                func_name = tool_call.function.name
                raw_args = json.loads(tool_call.function.arguments or "{}")
                func_args = {k: v for k, v in raw_args.items() if k.strip()}
                func_to_call = AVAILABLE_FUNCTIONS.get(func_name)
                if func_to_call:
                    result = func_to_call(**func_args)
                    tools_used.append(func_name)
                    messages.append({
                        "role": "tool",
                        "tool_call_id": tool_call.id,
                        "name": func_name,
                        "content": str(result),
                    })

            second_response = client.chat.completions.create(
                model=MODEL,
                messages=messages,
            )
            reply = second_response.choices[0].message.content or "Task completed."
        else:
            reply = response_message.content or "Task completed."

        tool_label = ", ".join(tools_used) if tools_used else "none"
        log_interaction(prompt, tool_label, reply)
        return jsonify({"response": reply, "tools_used": tools_used})
    except Exception as e:
        return jsonify({"error": str(e)}), 500

if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000)


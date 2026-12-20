<?php
$db_host = 'localhost';
$db_user = 'cloud_user';
$db_pass = 'YOUR_DB_PASSWORD';
$db_name = 'cloud_app';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$status_message = "";

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $review = intval($_POST['review'] ?? 5);
    $comment = trim($_POST['comment'] ?? '');

    if (!empty($name) && !empty($comment) && $review >= 1 && $review <= 5) {
        $stmt = $conn->prepare("INSERT INTO comments (name, review, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $name, $review, $comment);
        if ($stmt->execute()) {
            $status_message = "<div class='alert success'>Review saved to database successfully!</div>";
        } else {
            $status_message = "<div class='alert error'>Failed to save review to database.</div>";
        }
        $stmt->close();
    } else {
        $status_message = "<div class='alert error'>Please complete all fields.</div>";
    }
}

// Fetch Existing Comments
$result = $conn->query("SELECT * FROM comments ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cloud Web App | 2k23/IT/87</title>
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --accent: #38bdf8;
            --text: #f8fafc;
            --muted: #94a3b8;
            --border: #334155;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--bg); color: var(--text); padding: 2rem 1rem; display: flex; justify-content: center; }
        .container { max-width: 800px; width: 100%; }

        header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            border: 1px solid var(--border);
            border-radius: 12px;
        }

        h1 { color: var(--accent); font-size: 2rem; margin-bottom: 0.5rem; }
        .badge { background: #0284c7; color: white; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.85rem; font-weight: bold; display: inline-block; }

        .card {
            background-color: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.8rem;
            margin-bottom: 2rem;
        }

        .card h2 { color: var(--accent); margin-bottom: 1rem; border-bottom: 2px solid var(--border); padding-bottom: 0.5rem; }
        .card p { line-height: 1.7; color: #cbd5e1; margin-bottom: 1rem; }

        .form-group { margin-bottom: 1.2rem; }
        label { display: block; margin-bottom: 0.4rem; color: var(--muted); font-weight: 600; }
        input, select, textarea { width: 100%; padding: 0.8rem; background: #0f172a; border: 1px solid var(--border); border-radius: 6px; color: white; font-size: 1rem; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); }

        button {
            width: 100%; padding: 0.9rem; background-color: var(--accent); color: #0f172a;
            border: none; border-radius: 6px; font-weight: bold; font-size: 1rem; cursor: pointer;
        }
        button:hover { background-color: #0284c7; color: white; }

        .alert { padding: 0.8rem; border-radius: 6px; margin-bottom: 1rem; font-weight: bold; }
        .alert.success { background-color: #065f46; color: #34d399; }
        .alert.error { background-color: #991b1b; color: #fca5a5; }

        .comment-item {
            background: #0f172a; border-left: 4px solid var(--accent);
            padding: 1rem; margin-bottom: 1rem; border-radius: 0 8px 8px 0;
        }
        .comment-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; }
        .author { font-weight: bold; color: var(--accent); }
        .rating { color: #f59e0b; }
        .date { font-size: 0.75rem; color: var(--muted); }
        .comment-text { color: #e2e8f0; }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>welcome to the cloud of 2k23/IT/87</h1>
        <span class="badge">AWS EC2 Linux + PHP + MySQL Stack</span>
    </header>

    <div class="card">
        <h2>What Actually is Cloud?</h2>
        <p>
            Cloud computing is the on-demand delivery of IT resources—including compute power, database storage, networking, and software applications—over the internet with pay-as-you-go pricing.
        </p>
        <p>
            Instead of buying, owning, and maintaining physical servers and data centers, users can access technology services asynchronously from a cloud provider like Amazon Web Services (AWS). Key characteristics include rapid elasticity, on-demand self-service, broad network access, resource pooling, and measured service delivery.
        </p>
    </div>

    <div class="card">
        <h2>Submit Your Review & Comment</h2>
        <?= $status_message ?>
        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Your Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required>
            </div>
            <div class="form-group">
                <label for="review">Rating / Review (1 to 5 Stars)</label>
                <select id="review" name="review" required>
                    <option value="5">⭐⭐⭐⭐⭐ (5/5) - Excellent</option>
                    <option value="4">⭐⭐⭐⭐ (4/5) - Very Good</option>
                    <option value="3">⭐⭐⭐ (3/5) - Good</option>
                    <option value="2">⭐⭐ (2/5) - Fair</option>
                    <option value="1">⭐ (1/5) - Poor</option>
                </select>
            </div>
            <div class="form-group">
                <label for="comment">Your Comment</label>
                <textarea id="comment" name="comment" rows="4" placeholder="Write your thoughts here..." required></textarea>
            </div>
            <button type="submit">Submit to Database</button>
        </form>
    </div>

    <div class="card">
        <h2>Live Database Feedback</h2>
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="comment-item">
                    <div class="comment-header">
                        <span class="author"><?= htmlspecialchars($row['name']) ?></span>
                        <span class="rating"><?= str_repeat('★', $row['review']) . str_repeat('☆', 5 - $row['review']) ?></span>
                    </div>
                    <p class="comment-text"><?= htmlspecialchars($row['comment']) ?></p>
                    <div class="date"><?= $row['created_at'] ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No reviews submitted yet. Be the first to comment!</p>
        <?php endif; ?>
    </div>
</div>
<div style="margin: 30px auto; max-width: 700px; padding: 20px; border: 1px solid #ccc; border-radius: 8px; font-family: Arial, sans-serif;">
  <h3>Ask the AI Agent</h3>
  <p style="font-size: 14px; color: #555;">Try: <em>"Check the server status"</em> or <em>"Show the latest reviews"</em></p>
  <input type="text" id="agentPrompt" placeholder="Type your question..." style="width: 75%; padding: 10px; font-size: 14px;">
<pre id="agentReply" style="margin-top: 15px; padding: 12px; background: #0f172a; color: #e2e8f0; border: 1px solid #334155; border-radius: 4px; white-space: pre-wrap; font-family: inherit;"></pre>
  <button onclick="askAgent()" style="padding: 10px 16px; font-size: 14px; cursor: pointer;">Ask Agent</button>
</div>

<script>
async function askAgent() {
  const input = document.getElementById("agentPrompt");
  const replyBox = document.getElementById("agentReply");
  const prompt = input.value.trim();
  if (!prompt) return;

  replyBox.textContent = "Thinking...";
  try {
    const res = await fetch("/agent/ask", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ prompt })
    });
    const data = await res.json();
    if (data.error) {
      replyBox.textContent = "Error: " + data.error;
    } else {
      const toolNote = data.tools_used && data.tools_used.length
        ? "\n\n[Tools used: " + data.tools_used.join(", ") + "]"
        : "";
      replyBox.textContent = data.response + toolNote;
    }
  } catch (err) {
    replyBox.textContent = "Request failed: " + err.message;
  }
}
</script>

</body>
</html>

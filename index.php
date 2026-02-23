<?php

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
// এর নিচে তোমার আগের কোডগুলো থাকবে...
$conn = new mysqli("localhost", "root", "", "todolist");
if ($conn->connect_error) { die("Database Connection Failed!"); }

// টাস্ক বা রিসোর্স ম্যানেজমেন্ট লজিক
if (isset($_POST["addtask"])) {
    $task = $conn->real_escape_string($_POST["task"]);
    $priority = $_POST["priority"] ?? "Low";
    $category = $_POST["category"] ?? "Personal";
    $due_date = $_POST["due_date"];
    $notes = $conn->real_escape_string($_POST["notes"]);
    if (!empty(trim($task))) {
        $conn->query("INSERT INTO tasks (task, priority, category, due_date, notes) VALUES ('$task', '$priority', '$category', '$due_date', '$notes')");
        header("Location: index.php"); exit();
    }
}

// ডিলিট এবং কমপ্লিট লজিক
if (isset($_GET["delete"])) { $id = (int)$_GET["delete"]; $conn->query("DELETE FROM tasks WHERE id = $id"); header("Location: index.php"); exit(); }
if (isset($_GET["complete"])) { $id = (int)$_GET["complete"]; $conn->query("UPDATE tasks SET status ='completed' WHERE id = $id"); header("Location: index.php"); exit(); }

// সার্চ এবং ফিল্টার লজিক (A+ এর জন্য এটিই মেইন লজিক)
$search = $_GET['search'] ?? '';
$filter_cat = $_GET['filter_cat'] ?? '';

$query = "SELECT * FROM tasks WHERE (task LIKE '%$search%' OR notes LIKE '%$search%')";
if($filter_cat != '') { 
    $query .= " AND category = '$filter_cat'"; 
}
$query .= " ORDER BY status ASC, id DESC";

$result = $conn->query($query);

// অ্যানালিটিক্স ক্যালকুলেশন
$total = $conn->query("SELECT COUNT(*) as t FROM tasks")->fetch_assoc()['t'];
$done = $conn->query("SELECT COUNT(*) as t FROM tasks WHERE status='completed'")->fetch_assoc()['t'];
$percent = ($total > 0) ? round(($done / $total) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResourcePro | Personal Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary-bg: #f3f4f6; --sidebar-color: #0f172a; --accent-color: #6366f1; --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
        body { background: var(--primary-bg); font-family: 'Inter', sans-serif; color: #1f2937; overflow-x: hidden; }
        .sidebar { background: var(--sidebar-color); height: 100vh; color: #f8fafc; padding: 2.5rem 1.5rem; position: fixed; width: 280px; border-right: 1px solid rgba(255,255,255,0.1); z-index: 1000; }
        .stat-box { background: rgba(255, 255, 255, 0.05); border-radius: 20px; padding: 1.5rem; border: 1px solid rgba(255, 255, 255, 0.1); }
        .main-content { margin-left: 280px; padding: 3rem; }
        .card-task { border: none; border-radius: 24px; box-shadow: var(--card-shadow); transition: 0.3s; background: #ffffff; overflow: hidden; }
        .card-task:hover { transform: translateY(-8px); }
        .priority-High { border-left: 8px solid #ef4444; }
        .priority-Medium { border-left: 8px solid #f59e0b; }
        .priority-Low { border-left: 8px solid #10b981; }
        .completed { opacity: 0.6; filter: grayscale(0.5); background: #f9fafb; }
        .completed h5 { text-decoration: line-through; }
        .btn-add { background: var(--accent-color); color: white; border: none; padding: 0.8rem; border-radius: 12px; }
        .form-control, .form-select { border-radius: 12px; padding: 0.75rem; border: 1px solid #e5e7eb; background-color: #f9fafb; }
        .badge-custom { font-size: 0.75rem; padding: 0.4rem 0.8rem; border-radius: 9999px; background: #eef2ff; color: #4338ca; font-weight: 600; }
        .sidebar-label { color: rgba(255, 255, 255, 0.6); font-weight: 600; font-size: 0.7rem; letter-spacing: 1px; }
    </style>
</head>
<body>

<div class="sidebar d-none d-lg-block">
    <div class="mb-5">
        <h3 class="fw-bold text-white mb-1">Resource<span style="color: var(--accent-color);">Pro</span></h3>
        <p class="small text-muted">Management System v2.0</p>
    </div>
    
    <div class="stat-box text-center mb-5">
        <p class="sidebar-label mb-1 text-uppercase">Completion Rate</p>
        <h1 class="fw-bold mb-2 text-white"><?php echo $percent; ?>%</h1>
        <div class="progress bg-dark" style="height: 8px; border-radius: 20px;">
            <div class="progress-bar" style="width: <?php echo $percent; ?>%; background: var(--accent-color);"></div>
        </div>
    </div>
    
    <div class="ps-2">
        <div class="mb-4">
            <small class="sidebar-label d-block mb-1">TOTAL RESOURCES</small>
            <span class="fw-bold h4 text-white"><?php echo $total; ?></span>
        </div>
        <div>
            <small class="sidebar-label d-block mb-1">COMPLETED</small>
            <span class="fw-bold h4 text-white"><?php echo $done; ?></span>
        </div>
    </div>
</div>

<div class="main-content">
    <div class="container-fluid">
        <header class="mb-5 d-flex justify-content-between align-items-start">
            <div>
                <h2 class="fw-700 text-dark mb-1">System Dashboard</h2>
                <p class="text-secondary mb-0">Advanced Resource Tracking & Management.</p>
            </div>
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search resources..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                <select name="filter_cat" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="Study" <?php if($filter_cat=='Study') echo 'selected'; ?>>Study</option>
                    <option value="Work" <?php if($filter_cat=='Work') echo 'selected'; ?>>Work</option>
                    <option value="Personal" <?php if($filter_cat=='Personal') echo 'selected'; ?>>Personal</option>
                </select>
                <a href="index.php" class="btn btn-light border rounded-3">Reset</a>
            </form>
        </header>

        <div class="card card-task p-4 mb-5 border-0 shadow-sm">
            <form action="index.php" method="POST" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small fw-bold text-muted text-uppercase">Resource / Task Name</label>
                    <input type="text" name="task" class="form-control" placeholder="Enter title..." required autocomplete="off">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted text-uppercase">Priority</label>
                    <select name="priority" class="form-select">
                        <option value="Low">Low</option>
                        <option value="Medium">Medium</option>
                        <option value="High">High</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted text-uppercase">Category</label>
                    <select name="category" class="form-select">
                        <option value="Study">Study</option>
                        <option value="Work">Work</option>
                        <option value="Personal">Personal</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted text-uppercase">Deadline</label>
                    <input type="date" name="due_date" class="form-control">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" name="addtask" class="btn btn-add w-100 fw-bold">+</button>
                </div>
                <div class="col-12 mt-2">
                    <textarea name="notes" class="form-control" placeholder="Additional details or resource links..." rows="1" autocomplete="off"></textarea>
                </div>
            </form>
        </div>

        <div class="row g-4">
            <?php if($result->num_rows == 0): ?>
                <div class="col-12 text-center py-5 text-muted">No records found matching your selection.</div>
            <?php endif; ?>

            <?php while($row = $result->fetch_assoc()): ?>
            <div class="col-xl-4 col-md-6">
                <div class="card card-task h-100 priority-<?php echo $row['priority']; ?> <?php echo ($row['status'] == 'completed') ? 'completed' : ''; ?>">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge-custom"><?php echo $row['category']; ?></span>
                            <small class="text-muted fw-bold">📅 <?php echo ($row['due_date'] && $row['due_date'] != '0000-00-00') ? $row['due_date'] : 'No Date'; ?></small>
                        </div>
                        <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($row['task']); ?></h5>
                        <p class="text-muted small mb-4 flex-grow-1"><?php echo htmlspecialchars($row['notes'] ?: 'No additional notes'); ?></p>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <span class="small fw-bold <?php echo ($row['priority'] == 'High') ? 'text-danger' : ($row['priority'] == 'Medium' ? 'text-warning' : 'text-success'); ?>">
                                ● <?php echo $row['priority']; ?>
                            </span>
                            <div class="btn-group gap-1">
                                <?php if($row['status'] != 'completed'): ?>
                                    <a href="index.php?complete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary border-0 fw-bold">Done</a>
                                <?php endif; ?>
                                <a href="index.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger border-0 fw-bold" onclick="return confirm('Delete record?')">✖</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

</body>
</html>
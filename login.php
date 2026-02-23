<?php
session_start();
$conn = new mysqli("localhost", "root", "", "todolist");

if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    $result = $conn->query("SELECT * FROM users WHERE username='$user' AND password='$pass'");
    
    if ($result->num_rows > 0) {
        $_SESSION['user'] = $user;
        header("Location: index.php");
    } else {
        $error = "Invalid Username or Password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | ResourcePro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0f172a; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; }
        .login-card { background: white; padding: 2rem; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); width: 350px; }
    </style>
</head>
<body>
    <div class="login-card text-center">
        <h3 class="fw-bold mb-4">Resource<span class="text-primary">Pro</span> Login</h3>
        <?php if(isset($error)) echo "<div class='alert alert-danger small'>$error</div>"; ?>
        <form method="POST">
            <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
            <button type="submit" name="login" class="btn btn-primary w-100 fw-bold">Login</button>
        </form>
    </div>
</body>
</html>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

<?php
session_start();
include("../includes/db.php");

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    // SIMPLE LOGIN (you can improve later)
    if($username == "admin" && $password == "admin123"){
        $_SESSION['admin'] = true;
        header("Location: dashboard.php");
    } else {
        echo "Invalid Login";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="flex items-center justify-center h-screen bg-gray-100">

<form method="POST" class="bg-white p-6 shadow rounded w-80">
    <h2 class="text-xl mb-4">Admin Login</h2>

    <input type="text" name="username" placeholder="Username" class="border p-2 w-full mb-3" required>
    <input type="password" name="password" placeholder="Password" class="border p-2 w-full mb-3" required>

    <button name="login" class="bg-blue-500 text-white w-full py-2">Login</button>
</form>

</body>
</html>
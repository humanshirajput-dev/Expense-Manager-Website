<?php
session_start();
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $user_id = isset($_SESSION["user_id"]) ? (int) $_SESSION["user_id"] : 0;

    if ($user_id <= 0) {
        $reqEmail = strtolower(trim($_POST["user_email"] ?? ""));
        $reqName  = trim($_POST["user_name"] ?? "");

        if ($reqEmail !== "") {
            $uStmt = $conn->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
            $uStmt->bind_param("s", $reqEmail);
            $uStmt->execute();
            $uRes = $uStmt->get_result();
            if ($uRow = $uRes->fetch_assoc()) {
                $user_id = (int) $uRow["id"];
                $_SESSION["user_id"] = $user_id;
                $_SESSION["user_name"] = $uRow["name"];
            }
            $uStmt->close();

            if ($user_id <= 0) {
                $finalName = $reqName !== "" ? $reqName : ucfirst(strstr($reqEmail, "@", true) ?: "User");
                $dummyPass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                $ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $ins->bind_param("sss", $finalName, $reqEmail, $dummyPass);
                if ($ins->execute()) {
                    $user_id = (int) $ins->insert_id;
                    $_SESSION["user_id"] = $user_id;
                    $_SESSION["user_name"] = $finalName;
                }
                $ins->close();
            }
        }
    }

    if ($user_id <= 0) {
        header("Location: profile.html");
        exit;
    }

    $title = trim($_POST["title"] ?? "");
    $amount = $_POST["amount"] ?? 0;
    $category = trim($_POST["category"] ?? "");
    $expense_date = $_POST["expense_date"] ?? "";
    $payment_mode = trim($_POST["payment_mode"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    $stmt = $conn->prepare(
        "INSERT INTO expenses (user_id, title, amount, category, expense_date, payment_mode, notes) VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("isdssss", $user_id, $title, $amount, $category, $expense_date, $payment_mode, $notes);
    $stmt->execute();
    $stmt->close();

    header("Location: transactionhistory.php");
    exit;
}

header("Location: addexpense.php");
exit;
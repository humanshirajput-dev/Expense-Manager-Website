<?php
session_start();
require_once "db.php";
header("Content-Type: application/json");

$data = json_decode(file_get_contents("php://input"), true);
$name = trim($data["name"] ?? "");
$email = strtolower(trim($data["email"] ?? ""));

if ($email === "") {
    echo json_encode(["ok" => false, "message" => "Email is required"]);
    exit;
}

if ($name === "") {
    $name = ucfirst(strstr($email, "@", true) ?: "User");
}

$stmt = $conn->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($existing = $res->fetch_assoc()) {
    
    if ($name !== "" && $name !== $existing["name"]) {
        $upd = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
        $upd->bind_param("si", $name, $existing["id"]);
        $upd->execute();
        $upd->close();
        $existing["name"] = $name;
    }

    $_SESSION["user_id"] = (int) $existing["id"];
    $_SESSION["user_name"] = $existing["name"];
    $_SESSION["user_email"] = $existing["email"];
    $stmt->close();

    echo json_encode([
        "ok" => true,
        "status" => "existing",
        "user_id" => $_SESSION["user_id"],
        "name" => $_SESSION["user_name"],
        "email" => $_SESSION["user_email"]
    ]);
    exit;
}
$stmt->close();

$dummyPass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);

$ins = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$ins->bind_param("sss", $name, $email, $dummyPass);

if ($ins->execute()) {
    $_SESSION["user_id"] = (int) $ins->insert_id;
    $_SESSION["user_name"] = $name;
    $_SESSION["user_email"] = $email;
    $ins->close();

    echo json_encode([
        "ok" => true,
        "status" => "created",
        "user_id" => $_SESSION["user_id"],
        "name" => $_SESSION["user_name"],
        "email" => $_SESSION["user_email"]
    ]);
} else {
    $err = $ins->error;
    $ins->close();
    echo json_encode(["ok" => false, "message" => "Failed to create user: " . $err]);
}
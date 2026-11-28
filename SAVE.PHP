
<?php
include "db.php";

$message = "";
$success = false;

if (isset($_POST['submit'])) {
    $first_name = trim($_POST['first_name'] ?? "");
    $last_name = trim($_POST['last_name'] ?? "");
    $address = trim($_POST['address'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $phone_number = trim($_POST['phone_number'] ?? "");
    $gender = $_POST['gender'] ?? "";
    $membership_duration = $_POST['membership_duration'] ?? "";

    if (
        empty($first_name) ||
        empty($last_name) ||
        empty($address) ||
        empty($email) ||
        empty($phone_number) ||
        empty($gender) ||
        empty($membership_duration)
    ) {
        $message = "All fields are required.";
    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email address.";
    }

    elseif (!preg_match('/^07[0-9]{8}$/', $phone_number)) {
        $message = "Invalid phone number.";
    }

    elseif (!in_array($gender, ["Male", "Female"], true)) {
        $message = "Invalid gender selection.";
    }

    elseif (!in_array($membership_duration,
        ["1 Year", "3 Years", "5 Years"], true)) {
        $message = "Invalid membership duration.";
    } else {
        $sql = "INSERT INTO EmployeeTable
        (first_name, last_name, address, email,
         phone_number, gender, membership_duration)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $message = "Database error: unable to prepare the save operation.";
        } else {
            $stmt->bind_param(
                "sssssss",
                $first_name,
                $last_name,
                $address,
                $email,
                $phone_number,
                $gender,
                $membership_duration
            );

            if ($stmt->execute()) {
                $message = "Employee details saved successfully!";
                $success = true;
            } else {
                $message = "Error saving employee details.";
            }

            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Save Employee Bio-Data</title>
    <link rel="stylesheet" href="STYLE.css">
</head>
<body>
<div class="container">
    <h2>Save Result</h2>
    <p><?= htmlspecialchars($message) ?></p>
    <?php if (!$success): ?>
        <p><a href="INDEX.PHP">Return to the form</a></p>
    <?php endif; ?>
    <?php if ($success): ?>
        <p><a href="INDEX.PHP">Add another employee</a></p>
    <?php endif; ?>
</div>
</body>
</html>

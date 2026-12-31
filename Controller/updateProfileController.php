<?php
require_once __DIR__ . "/../auth.php";
requireLogin();
postOnly();
require_once __DIR__ . "/../Model/Customer.php";

$userId = (int) $_SESSION["LoggedInId"];
$existing = getCustomerAuthById($userId);
if (!$existing) {
    die("Account no longer exists.");
}

$fullName = textInput($_POST, "fullName");
$phone = textInput($_POST, "phone");
$nidLicense = textInput($_POST, "nidLicense");
$address = textInput($_POST, "address");

$errors = [];

if ($fullName === "") {
    $errors["fullName"] = "Full name is required.";
} elseif (strlen($fullName) > 100 || !preg_match("/^[\p{L} '-]+$/u", $fullName)) {
    $errors["fullName"] = "Only letters, spaces, ' and - allowed.";
}

if ($phone === "") {
    $errors["phone"] = "Phone number is required.";
} elseif (!preg_match("/^\d{11}$/", $phone)) {
    $errors["phone"] = "Phone must be 11 digits.";
}

if (strlen($nidLicense) > 50 || ($nidLicense !== "" && !preg_match("/^[A-Za-z0-9-]+$/", $nidLicense))) {
    $errors["nidLicense"] = "Use letters, numbers, and hyphens only.";
}

if ($address === "") {
    $errors["address"] = "Address is required.";
} elseif (strlen($address) > 255) {
    $errors["address"] = "Address must be 255 characters or fewer.";
}

$newPhoto = $existing["photo"] ?? "";
$uploadedNow = false;
$destination = "";
$photo = $_FILES["profilePhoto"] ?? null;

if ($photo !== null && $photo["error"] !== UPLOAD_ERR_NO_FILE) {
    if ($photo["error"] !== UPLOAD_ERR_OK || !is_string($photo["tmp_name"]) || !is_uploaded_file($photo["tmp_name"])) {
        $errors["profilePhoto"] = "Upload failed.";
    } elseif ($photo["size"] > 2 * 1024 * 1024) {
        $errors["profilePhoto"] = "Maximum size is 2 MB.";
    } else {
        $mimeType = mime_content_type($photo["tmp_name"]);
        if ($mimeType === "image/jpeg") {
            $extension = ".jpg";
        } elseif ($mimeType === "image/png") {
            $extension = ".png";
        } else {
            $errors["profilePhoto"] = "Only JPG or PNG allowed.";
        }

        if (empty($errors)) {
            $candidate = bin2hex(random_bytes(16)) . $extension;
            $destination = __DIR__ . "/../uploads/" . $candidate;
            if (move_uploaded_file($photo["tmp_name"], $destination)) {
                $newPhoto = $candidate;
                $uploadedNow = true;
            } else {
                $errors["profilePhoto"] = "Could not save photo.";
            }
        }
    }
}

if (empty($errors)) {
    if (updateCustomerProfile($userId, $fullName, $phone, $nidLicense, $address, $newPhoto)) {
        $_SESSION["LoggedInFullName"] = $fullName;
        $_SESSION["DashboardMessage"] = "Profile updated successfully.";
        header("Location: ../View/customer_dashboard.php#profile");
        exit;
    }
    if ($uploadedNow && $destination !== "" && file_exists($destination)) {
        unlink($destination);
    }
    $errors["Form"] = "Could not update profile.";
} else {
    if ($uploadedNow && $destination !== "" && file_exists($destination)) {
        unlink($destination);
    }
}

$_SESSION["ProfileErrors"] = $errors;
$_SESSION["ProfileOld"] = [
    "fullName" => $fullName,
    "phone" => $phone,
    "nidLicense" => $nidLicense,
    "address" => $address,
];
header("Location: ../View/customer_dashboard.php#edit-profile");
exit;

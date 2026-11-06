<?php
include 'config.php';

// Handle form submission when user adds a new resource
$success_message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $conn->real_escape_string($_POST['title']);
    $category = $conn->real_escape_string($_POST['category']);
    $description = $conn->real_escape_string($_POST['description']);
    $price = $conn->real_escape_string($_POST['price']);
    $owner_name = $conn->real_escape_string($_POST['owner_name']);

    $sql = "INSERT INTO resources (title, category, description, price, owner_name) VALUES ('$title', '$category', '$description', '$price', '$owner_name')";
    
    if ($conn->query($sql) === TRUE) {
        $success_message = "Resource listed successfully!";
    } else {
        $error_message = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CampusSphere - Peer Resource Catalog</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f9f9f9; }
        .container { max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0px 0px 10px rgba(0,0,0,0.1); }
        input, select, textarea { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ccc; border-radius: 4px; }
        button { background: #007bff; color: white; border: none; padding: 10px 15px; cursor: pointer; border-radius: 4px; }
        button:hover { background: #0056b3; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f2f2f2; }
        .success { color: green; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="container">
    <h2>Peer Resource & Textbook Catalog</h2>
    
    <?php if(!empty($success_message)) echo "<p class='success'>$success_message</p>"; ?>

    <!-- Form to Add Resource -->
    <form method="POST" action="">
        <h3>List an Item or Textbook</h3>
        <input type="text" name="title" placeholder="Resource / Book Title" required>
        <select name="category" required>
            <option value="">Select Category</option>
            <option value="Textbook">Textbook</option>
            <option value="Lab Equipment">Lab Equipment</option>
            <option value="Electronics">Electronics</option>
            <option value="Notes">Study Notes</option>
        </select>
        <textarea name="description" placeholder="Brief description (edition, condition, etc.)" required></textarea>
        <input type="number" step="0.01" name="price" placeholder="Rental/Sale Price (BDT)" required>
        <input type="text" name="owner_name" placeholder="Your Name" required>
        <button type="submit">Publish Resource</button>
    </form>

    <hr style="margin: 40px 0;">

    <!-- Display Available Resources -->
    <h3>Available Campus Resources</h3>
    <table>
        <tr>
            <th>Title</th>
            <th>Category</th>
            <th>Description</th>
            <th>Price</th>
            <th>Owner</th>
        </tr>
        <?php
        $result = $conn->query("SELECT * FROM resources ORDER BY id DESC");
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>{$row['title']}</td>
                        <td>{$row['category']}</td>
                        <td>{$row['description']}</td>
                        <td>BDT {$row['price']}</td>
                        <td>{$row['owner_name']}</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No resources listed yet. Be the first!</td></tr>";
        }
        ?>
    </table>
</div>

</body>
</html>
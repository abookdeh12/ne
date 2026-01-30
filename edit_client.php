<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if (!hasAccess('clients')) {
    die('Access denied');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get client data
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$id]);
$client = $stmt->fetch();

if (!$client) {
    header('Location: clients.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $family_name = $_POST['family_name'];
    $phone = $_POST['phone'];
    $gender = $_POST['gender'];
    $location = $_POST['location'] ?? '';
    $referral = $_POST['referral'];
    $referral_other = $_POST['referral_other'] ?? '';
    $note = $_POST['note'];
    
    if ($referral == 'Other') {
        $referral = null;
    }
    
    $stmt = $pdo->prepare("UPDATE clients SET name = ?, family_name = ?, phone = ?, gender = ?, location = ?, referral = ?, referral_other = ?, note = ? WHERE id = ?");
    $stmt->execute([$name, $family_name, $phone, $gender, $location, $referral, $referral_other, $note, $id]);
    
    header('Location: clients.php?updated=1');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Client - Gym System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .edit-form {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            max-width: 600px;
        }
        
        .referral-checkbox {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        
        .referral-checkbox label {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .referral-checkbox input {
            width: auto;
            margin-right: 5px;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="header">
            <h1>Edit Client</h1>
            <div class="user-info">
                <a href="clients.php" class="btn-back">Back to Clients</a>
            </div>
        </div>
        
        <div class="edit-form">
            <form method="POST">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($client['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Family Name</label>
                    <input type="text" name="family_name" value="<?php echo htmlspecialchars($client['family_name']); ?>">
                </div>
                
                <div class="form-group">
                    <label>Phone Number *</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($client['phone']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Gender *</label>
                    <select name="gender" required>
                        <option value="male" <?php echo $client['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo $client['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" name="location" placeholder="Where is the client located?" value="<?php echo htmlspecialchars($client['location'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label>How did you hear about us?</label>
                    <div class="referral-checkbox">
                        <label><input type="radio" name="referral" value="Instagram" <?php echo $client['referral'] == 'Instagram' ? 'checked' : ''; ?>> Instagram</label>
                        <label><input type="radio" name="referral" value="Facebook" <?php echo $client['referral'] == 'Facebook' ? 'checked' : ''; ?>> Facebook</label>
                        <label><input type="radio" name="referral" value="Roof" <?php echo $client['referral'] == 'Roof' ? 'checked' : ''; ?>> Roof</label>
                        <label><input type="radio" name="referral" value="WOM" <?php echo $client['referral'] == 'WOM' ? 'checked' : ''; ?>> Word of Mouth</label>
                        <label><input type="radio" name="referral" value="Board" <?php echo $client['referral'] == 'Board' ? 'checked' : ''; ?>> Board</label>
                        <label><input type="radio" name="referral" value="Other" <?php echo $client['referral_other'] ? 'checked' : ''; ?> onclick="toggleOtherReferral()"> Other</label>
                    </div>
                    <input type="text" name="referral_other" id="otherReferralText" placeholder="Please specify..." 
                           value="<?php echo htmlspecialchars($client['referral_other']); ?>"
                           style="<?php echo $client['referral_other'] ? '' : 'display: none;'; ?> margin-top: 10px;">
                </div>
                
                <div class="form-group">
                    <label>Note</label>
                    <textarea name="note" rows="3"><?php echo htmlspecialchars($client['note']); ?></textarea>
                </div>
                
                <button type="submit" class="btn-primary">Update Client</button>
            </form>
        </div>
    </div>
    
    <script>
        function toggleOtherReferral() {
            var otherText = document.getElementById('otherReferralText');
            var otherRadio = document.querySelector('input[name="referral"][value="Other"]');
            if (otherRadio.checked) {
                otherText.style.display = 'block';
            } else {
                otherText.style.display = 'none';
            }
        }
        
        // Add event listeners to all referral radios
        document.querySelectorAll('input[name="referral"]').forEach(function(radio) {
            radio.addEventListener('change', function() {
                var otherText = document.getElementById('otherReferralText');
                if (this.value === 'Other') {
                    otherText.style.display = 'block';
                } else {
                    otherText.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Infra Monitoring System</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; padding: 20px; }
        .card { background: white; max-width: 800px; margin: 0 auto; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        h2 { text-align: center; color: #2c3e50; border-bottom: 3px solid #3498db; padding-bottom: 15px; }
        .row { display: flex; gap: 20px; margin-bottom: 15px; }
        .col { flex: 1; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #555; }
        input, textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .file-box { background: #f8f9fa; padding: 15px; border: 2px dashed #ccc; border-radius: 6px; text-align: center; }
        .file-box input { border: none; padding: 0; }
        button { width: 100%; padding: 15px; background: #2980b9; color: white; border: none; border-radius: 6px; font-size: 18px; font-weight: bold; cursor: pointer; margin-top: 20px; transition: 0.3s; }
        button:hover { background: #1f6391; }
        .note { font-size: 0.85rem; color: #e74c3c; margin-top: 5px; }
    </style>
    <script>
        function validateFiles(input) {
            if (input.files.length > 4) {
                alert("You can only select a maximum of 4 photos.");
                input.value = ""; // Clear selection
            }
        }
    </script>
</head>
<body>

<div class="card">
    <h2>📸 Multi-Photo Report Generator</h2>
    <form action="generate.php" method="POST" enctype="multipart/form-data">
        
        <div class="row">
            <div class="col">
                <label>Owner Name</label>
                <input type="text" name="owner_name" placeholder="Name" required>
            </div>
            <div class="col">
                <label>Infra No.</label>
                <input type="text" name="infra_no" placeholder="Infra #" required>
            </div>
            <div class="col">
                <label>Barangay</label>
                <input type="text" name="barangay" value="Brgy. San Juan Baño">
            </div>
        </div>

        <div class="row" style="background: #eef2f3; padding: 15px; border-radius: 8px;">
            <div class="col">
                <h3>Left Side (Latest/After)</h3>
                <label>Visit Label</label>
                <input type="text" name="visit_left" placeholder="e.g. 6th Visit" required>
                <label>Date</label>
                <input type="date" name="date_left" required>
                <div class="file-box">
                    <label>Upload Photos (Max 4)</label>
                    <input type="file" name="photo_left[]" multiple accept="image/*" onchange="validateFiles(this)" required>
                    <div class="note">* Hold Ctrl to select multiple files</div>
                </div>
            </div>
        </div>

        <div class="row" style="background: #eef2f3; padding: 15px; border-radius: 8px;">
            <div class="col">
                <h3>Right Side (Previous/Before)</h3>
                <label>Visit Label</label>
                <input type="text" name="visit_right" placeholder="e.g. 5th Visit" required>
                <label>Date</label>
                <input type="date" name="date_right" required>
                <div class="file-box">
                    <label>Upload Photos (Max 4)</label>
                    <input type="file" name="photo_right[]" multiple accept="image/*" onchange="validateFiles(this)" required>
                    <div class="note">* Hold Ctrl to select multiple files</div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <label>Observation / Remarks</label>
                <textarea name="observation" rows="4" placeholder="Enter site findings..."></textarea>
            </div>
        </div>

        <button type="submit">Generate DOCX</button>
    </form>
</div>

</body>
</html>
<?php
ob_start(); 
session_start();
include 'db.php';
?>
<style>
    .form-container {
        max-width: 900px;
        margin: 20px auto;
        font-family: Arial, sans-serif;
        border: 1px solid #ddd;
        padding: 0;
        background-color: #fff;
    }
    .form-header {
        color: #a31d1d;
        border-bottom: 2px solid #a31d1d;
        padding: 15px;
        margin: 0;
    }
    .form-section {
        padding: 15px;
        border-bottom: 1px solid #eee;
    }
    .section-title {
        color: #a31d1d;
        font-weight: bold;
        margin-bottom: 15px;
        font-size: 1.1rem;
    }
    .row {
        display: flex;
        gap: 20px;
        margin-bottom: 15px;
    }
    .form-group {
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    label {
        font-size: 0.9rem;
        font-weight: bold;
        margin-bottom: 5px;
    }
    input, select {
        padding: 8px;
        border: 1px solid #ccc;
        border-radius: 4px;
        width: 100%;
    }
    .btn-submit {
        background-color: #a31d1d;
        color: white;
        padding: 10px 40px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        float: right;
        margin: 20px 0;
        font-weight: bold;
    }
    .btn-submit:hover {
        background-color: #821515;
    }
    .clearfix::after {
        content: "";
        clear: both;
        display: table;
    }
</style>

<div class="form-container">
    <h1 class="form-header">Create Application</h1>

    <form action="submit_application.php" method="POST">
        <div class="form-section">
            <div class="section-title">Personal Information</div>
            <div class="row">
                <div class="form-group">
                    <label>Last Name*</label>
                    <input type="text" name="last_name" required>
                </div>
                <div class="form-group">
                    <label>First Name*</label>
                    <input type="text" name="first_name" required>
                </div>
                <div class="form-group">
                    <label>Middle Name*</label>
                    <input type="text" name="middle_name" required>
                </div>
            </div>
            <div class="row">
                <div class="form-group">
                    <label>Employee ID*</label>
                    <input type="text" name="employee_id" required>
                </div>
                <div class="form-group">
                    <label>Birthday*</label>
                    <input type="date" name="birthday" required>
                </div>
                <div class="form-group">
                    <label>Gender*</label>
                    <select name="gender" required>
                        <option value="">Select...</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-title">Professional Information</div>
            <div class="row">
                <div class="form-group">
                    <label>Level*</label>
                    <select name="level" required>
                        <option value="">School</option>
                        <option value="">Division</option>
                        <option value="">Regional</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>City/Province/Division/Regional*</label>
                    <select name="location" required>
                        <option value="">Select Location</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>School/DO/RO</label>
                    <select name="office">
                        <option value="">Select Office</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="form-group">
                    <label>Department*</label>
                    <select name="department" required>
                        <option value="">Select Department</option>
                    </select>
                </div>
                <div class="form-group" style="flex: 2;">
                    <label>Position*</label>
                    <input type="text" name="position" required>
                </div>
            </div>
        </div>

        <div class="form-section">
            <div class="section-title">Travel Details</div>
            <div class="row">
                <div class="form-group">
                    <label>Inclusive Dates*</label>
                    <input type="text" name="dates" placeholder="e.g. Oct 10-12, 2023" required>
                </div>
                <div class="form-group">
                    <label>Destination*</label>
                    <input type="text" name="destination" required>
                </div>
                <div class="form-group" style="flex: 1.5;">
                    <label>Purpose of Travel*</label>
                    <input type="text" name="purpose" required>
                </div>
            </div>
        </div>

        <div class="clearfix">
            <button type="submit" class="btn-submit">Submit</button>
        </div>
    </form>
</div>

<?php
$page_content = ob_get_clean();
include 'adminnav.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Bio-Data Form</title>
    <link rel="stylesheet" href="STYLE.css">
</head>

<body>

<div class="container">

    <h2>Employee Bio-Data Form</h2>

    <form action="SAVE.PHP" method="POST">

        <label>First Name:</label>
        <input type="text" name="first_name" required>

        <label>Last Name:</label>
        <input type="text" name="last_name" required>

        <label>Address:</label>
        <input type="text" name="address" required>

        <label>Email ID:</label>
        <input type="email" name="email" required>

        <label>Phone Number:</label>
        <input type="tel" name="phone_number"
               pattern="07[0-9]{8}"
               title="Enter a 10-digit number starting with 07"
               required>

        <label>Gender:</label>

        <div class="gender">
            <input type="radio" name="gender"
                   value="Male" required> Male

            <input type="radio" name="gender"
                   value="Female"> Female
        </div>

        <label>Membership Duration:</label>

        <select name="membership_duration" required>
            <option value="">Select Duration</option>
            <option value="1 Year">1 Year</option>
            <option value="3 Years">3 Years</option>
            <option value="5 Years">5 Years</option>
        </select>

        <div class="buttons">
            <button type="submit" name="submit">
                Submit
            </button>

            <button type="reset">
                Reset
            </button>
        </div>

    </form>

</div>

</body>
</html>

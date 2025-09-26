<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - Timevault</title>
    <style>
        /* General Styles */
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f9;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: #333;
        }

        /* Container Styling */
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            padding: 30px;
            box-sizing: border-box;
            text-align: center;
        }

        /* Title */
        .title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #333;
        }

        /* Message */
        .message {
            font-size: 16px;
            margin-bottom: 20px;
            color: #555;
            line-height: 1.6;
        }

        /* Buttons */
        .btn {
            display: inline-block;
            width: 100%;
            padding: 12px;
            background-color: #1ab394;
            border: none;
            color: white;
            border-radius: 4px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #18a085;
        }

        /* Link for Resending */
        .resend-link {
            font-size: 14px;
            margin-top: 20px;
            display: block;
            color: #1ab394;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .resend-link:hover {
            color: #18a085;
        }

        /* Close Button */
        .close-btn {
            margin-top: 20px;
            font-size: 14px;
            color: #999;
            cursor: pointer;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .container {
                padding: 20px;
            }

            .title {
                font-size: 20px;
            }

            .message {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1 class="title">Verify Your Email</h1>
    <p class="message">
        A verification email has been sent to your email address. Please check your inbox and follow the instructions to verify your account.
    </p>
    <p class="message"> You can close this window. </p>
</div>
</body>
</html>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Confirmation Email</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            text-align: center;
        }

        h1 {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 20px;
        }

        p,
        div {
            font-size: 16px;
            color: #555;
            margin: 10px 0;
        }

        .otp-box {
            display: inline-block;
            background-color: #ebe3ff;
            font-size: 28px;
            font-weight: bold;
            padding: 12px 24px;
            border-radius: 6px;
            letter-spacing: 6px;
            color: #000;
            margin: 20px auto;
        }

        .footer {
            font-size: 14px;
            color: #777;
            margin-top: 30px;
        }

        .otp-content {
            line-height: 1.6
        }
    </style>
</head>

<body>
    <div class="container">
        <p style="font-size: 16px; margin-bottom: 10px;">Hello,</p>

        <p style="font-size: 15px; margin-bottom: 10px;">
            Your email has been successfully registered by our team.
        </p>

        <p style="font-size: 15px; margin-bottom: 10px;">
            To secure your access, please set your password using the button below.
        </p>

        <a href="{{ $link }}"
            style="display: inline-block; margin: 20px 0; padding: 12px 24px; background-color: #4CAF50; color: #ffffff; text-decoration: none; font-weight: bold; border-radius: 4px;">
            Set Your Password
        </a>

        <hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;">

        <p style="font-size: 14px; color: #777;">
            If you're having trouble clicking the "Set Your Password" button, copy and paste the URL
            below into your web browser:
        </p>
        <p style="word-break: break-all; color: #555; font-size: 14px;">
            <a href="{{ $link }}" style="color: #3869D4;">{{ $link }}</a>
        </p>

    </div>
</body>

</html>

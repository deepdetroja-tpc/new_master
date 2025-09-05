<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>{{ $group_name }}</title>
    <style>
        body {
            font-family: Arial, Helvetica;
            font-size: 0.70rem;
        }

        h3 {
            text-align: center;
            margin-bottom: 20px;
        }

        .message {
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 1px dashed #ccc;
        }

        .username {
            font-weight: bold;
            color: #333;
        }

        .timestamp {
            font-size: 11px;
            color: #888;
            margin-left: 5px;
        }

        .message-text {
            margin-top: 4px;
        }

        .message-file {
            margin-top: 6px;
            font-size: 11px;
            color: #007bff;
        }

        img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>

<body>
    <h3>{{ $group_name }}</h3>

    {!! $html !!}
</body>

</html>

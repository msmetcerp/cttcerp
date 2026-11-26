<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Employee PDF Export</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            background: white;
            width: 90%;
            max-width: 500px;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
            text-align: center;
        }

        h2 { color: #1f3a5f; }

        .progress {
            height: 14px;
            background: #e5e7eb;
            border-radius: 20px;
            overflow: hidden;
            margin: 25px 0 10px;
        }

        .progress-bar {
            height: 100%;
            width: 0;
            background: #1f3a5f;
            transition: width .4s ease;
        }

        .details {
            color: #555;
            margin: 12px 0;
        }

        .status {
            font-weight: bold;
            color: #1f3a5f;
        }

        .download {
            display: none;
            background: #198754;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            margin-top: 20px;
        }

        .error {
            color: #dc3545;
            margin-top: 15px;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Vendor Employee PDF Export</h2>

        <p class="status" id="status">Waiting for processing...</p>

        <div class="progress">
            <div class="progress-bar" id="progressBar"></div>
        </div>

        <p class="details" id="progressText">0%</p>

        <p class="details" id="employeeText">
            Preparing employee records...
        </p>

        <p class="error" id="errorText"></p>

        <a href="#" class="download" id="downloadButton">
            Download PDF
        </a>
    </div>

    <script>
        const statusUrl = @json(route(
            'vendor-employee-pdf-exports.status',
            ['export' => $export->id]
        ));

        async function checkProgress() {
            try {
                const response = await fetch(statusUrl, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Unable to retrieve export status.');
                }

                const data = await response.json();

                document.getElementById('status').textContent =
                    data.status.toUpperCase();

                document.getElementById('progressBar').style.width =
                    data.progress + '%';

                document.getElementById('progressText').textContent =
                    data.progress + '% completed';

                document.getElementById('employeeText').textContent =
                    data.processed_employees + ' / ' +
                    data.total_employees + ' employees processed';

                if (data.status === 'completed') {
                    const button = document.getElementById('downloadButton');
                    button.href = data.download_url;
                    button.style.display = 'inline-block';
                    return;
                }

                if (data.status === 'failed') {
                    document.getElementById('errorText').textContent =
                        data.error_message || 'PDF generation failed.';
                    return;
                }

                setTimeout(checkProgress, 3000);

            } catch (error) {
                document.getElementById('errorText').textContent =
                    error.message;

                setTimeout(checkProgress, 5000);
            }
        }

        checkProgress();
    </script>
</body>
</html>

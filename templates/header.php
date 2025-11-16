<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollment System</title>

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" xintegrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons (for sidebars) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Your Custom CSS -->
    <!-- This root-relative path assumes your domain is http://enrollment_system.test/ -->
    <link href="/assets/css/style.css" rel="stylesheet">

    <!-- Custom styles for the sidebar layout used in dashboards -->
    <style>
        .sidebar {
            min-height: 100vh;
            width: 280px;
            background-color: #343a40; /* Dark background */
            padding-top: 1rem;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            padding: 0.75rem 1.5rem;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #ffffff;
            background-color: #495057;
        }
        .sidebar .nav-link .bi {
            margin-right: 10px;
        }
        /* This class is used for the main content area next to the sidebar */
        .main-content {
            flex-grow: 1;
            min-height: 100vh;
            background-color: #f8f9fa;
        }
    </style>
</head>
<body class="bg-light">
<!--
  Note: A global <nav> is not included here because the
  login/register pages are standalone, and the dashboards
  (student, teacher, admin) use a full-height sidebar layout.
  This file just provides the <head> and opening <body> tag.
-->

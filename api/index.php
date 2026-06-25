<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit;
}

function json_response($data, $status = 200) {
  http_response_code($status);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data);
  exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blockDB";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  json_response([
    'error' => 'Connection failed',
    'details' => $conn->connect_error,
  ], 500);
}


$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Expect paths like: /api/home-data, /api/content, /api/content/like, /api/content/dislike
$base = '/api';
$route = $path;
if (str_starts_with($route, $base)) {
  $route = substr($route, strlen($base));
}
$route = '/' . ltrim($route, '/');

try {
  if ($method === 'GET' && $route === '/home-data') {
    $articles = $conn->query("SELECT id, type, title, content, tags, icon, author_image, likes, dislikes, created_at FROM content WHERE type='article' ORDER BY created_at DESC");
    $podcasts = $conn->query("SELECT id, type, title, content, tags, icon, author_image, likes, dislikes, created_at, audio_url FROM content WHERE type='podcast' ORDER BY created_at DESC");

    $top_articles = $conn->query("SELECT id, type, title, content, tags, icon, author_image, likes, dislikes, created_at FROM content WHERE type='article' ORDER BY likes DESC LIMIT 3");
    $top_podcasts = $conn->query("SELECT id, type, title, content, tags, icon, author_image, likes, dislikes, created_at, audio_url FROM content WHERE type='podcast' ORDER BY likes DESC LIMIT 3");

    $articles_arr = [];
    if ($articles && $articles->num_rows > 0) {
      while ($row = $articles->fetch_assoc()) $articles_arr[] = $row;
    }

    $podcasts_arr = [];
    if ($podcasts && $podcasts->num_rows > 0) {
      while ($row = $podcasts->fetch_assoc()) $podcasts_arr[] = $row;
    }

    $top_articles_arr = [];
    if ($top_articles && $top_articles->num_rows > 0) {
      while ($row = $top_articles->fetch_assoc()) $top_articles_arr[] = $row;
    }

    $top_podcasts_arr = [];
    if ($top_podcasts && $top_podcasts->num_rows > 0) {
      while ($row = $top_podcasts->fetch_assoc()) $top_podcasts_arr[] = $row;
    }

    json_response([
      'articles' => $articles_arr,
      'podcasts' => $podcasts_arr,
      'top_articles' => $top_articles_arr,
      'top_podcasts' => $top_podcasts_arr,
    ]);
  }

  if ($method === 'POST' && $route === '/content') {
    if (!isset($_POST['type'], $_POST['title'], $_POST['content'], $_POST['tags'], $_POST['icon'])) {
      json_response(['error' => 'Missing fields'], 400);
    }

    $type = $_POST['type'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $tags = $_POST['tags'];
    $icon = $_POST['icon'];

    // author_image upload
    $author_image = '';
    if (isset($_FILES['author_image']) && $_FILES['author_image']['error'] === UPLOAD_ERR_OK) {
      $target_dir = __DIR__ . '/../uploads/';
      if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

      $filename = basename($_FILES['author_image']['name']);
      $target_file = $target_dir . $filename;
      if (move_uploaded_file($_FILES['author_image']['tmp_name'], $target_file)) {
        $author_image = '../uploads/' . $filename;
      }
    }

    // audio_url upload for podcasts
    $audio_url = '';
    if ($type === 'podcast' && isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] === UPLOAD_ERR_OK) {
      $target_dir = __DIR__ . '/../audio/';
      if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

      $filename = basename($_FILES['audio_file']['name']);
      $target_file = $target_dir . $filename;
      if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $target_file)) {
        $audio_url = '../audio/' . $filename;
      }
    }

    $stmt = $conn->prepare("INSERT INTO content (type, title, content, tags, icon, author_image, audio_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) json_response(['error' => 'Prepare failed'], 500);

    $stmt->bind_param('sssssss', $type, $title, $content, $tags, $icon, $author_image, $audio_url);

    if ($stmt->execute()) {
      json_response(['ok' => true]);
    }

    json_response(['error' => $stmt->error], 500);
  }

  if ($method === 'POST' && ($route === '/content/like' || $route === '/content/dislike')) {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    $id = isset($data['id']) ? intval($data['id']) : 0;

    if ($id <= 0) json_response(['error' => 'Invalid id'], 400);

    if ($route === '/content/like') {
      $conn->query("UPDATE content SET likes = likes + 1 WHERE id = $id");
      json_response(['ok' => true]);
    } else {
      $conn->query("UPDATE content SET dislikes = dislikes + 1 WHERE id = $id");
      json_response(['ok' => true]);
    }
  }

  json_response(['error' => 'Not found'], 404);
} finally {
  $conn->close();
}


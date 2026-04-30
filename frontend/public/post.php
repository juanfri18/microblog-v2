<?php
session_start();
require_once '../config/database.php';
require_once '../config/redis.php';

// Validar que recibimos un ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$postId = (int)$_GET['id'];
$db = getDBConnection();
$redis = getRedisConnection();

// 1. Incrementar el contador de vistas en la Base de Datos
$db->query("UPDATE posts SET views = views + 1 WHERE id = $postId");

// 2. Intentar obtener el post y sus comentarios desde la caché de Redis
$cacheKey = "blog:post:{$postId}_data";
$cachedData = $redis->get($cacheKey);

if (!$cachedData) {
    // Si no está en caché, consultar a la Base de Datos
    // Obtener el post
    $stmt = $db->prepare("SELECT p.*, u.username FROM posts p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        die("<h1>Error 404: Post no encontrado</h1><a href='index.php'>Volver al inicio</a>");
    }

    // Obtener los comentarios
    $stmtComments = $db->prepare("SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id WHERE c.post_id = ? ORDER BY c.created_at DESC");
    $stmtComments->execute([$postId]);
    $comments = $stmtComments->fetchAll(PDO::FETCH_ASSOC);

    // Guardar en Redis por 60 segundos
    $dataToCache = ['post' => $post, 'comments' => $comments];
    $redis->setex($cacheKey, 60, json_encode($dataToCache));
} else {
    // Si está en caché, decodificar los datos
    $data = json_decode($cachedData, true);
    $post = $data['post'];
    $comments = $data['comments'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - MicroBlog</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .post-container, .comments-container { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); margin-bottom: 30px; }
        h1 { color: #333; margin-bottom: 15px; font-size: 2.2em; }
        .post-meta { display: flex; gap: 20px; color: #888; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .post-content { color: #444; line-height: 1.8; font-size: 1.1em; }
        .back-btn { display: inline-block; background: rgba(255,255,255,0.2); color: white; padding: 10px 20px; border-radius: 25px; text-decoration: none; font-weight: bold; margin-bottom: 20px; transition: background 0.3s; }
        .back-btn:hover { background: rgba(255,255,255,0.4); }
        .comments-title { color: #667eea; margin-bottom: 20px; font-size: 1.5em; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; }
        .comment { background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #764ba2; }
        .comment-meta { font-weight: bold; color: #333; margin-bottom: 5px; font-size: 0.9em; }
        .comment-meta span { color: #888; font-weight: normal; font-size: 0.85em; margin-left: 10px; }
        .comment-content { color: #555; line-height: 1.5; }
        .views-badge { background: #667eea; color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.85em; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">← Volver al inicio</a>
        
        <div class="post-container">
            <h1><?php echo htmlspecialchars($post['title']); ?></h1>
            <div class="post-meta">
                <span>👤 Autor: <?php echo htmlspecialchars($post['username']); ?></span>
                <span>📅 <?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></span>
                <span class="views-badge">👁️ <?php echo $post['views']; ?> vistas</span>
            </div>
            <div class="post-content">
                <?php echo nl2br(htmlspecialchars($post['content'])); ?>
            </div>
        </div>

        <div class="comments-container">
            <h2 class="comments-title">💬 Comentarios (<?php echo count($comments); ?>)</h2>
            
            <?php if (empty($comments)): ?>
                <p style="color: #888; text-align: center; font-style: italic;">Aún no hay comentarios.</p>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <div class="comment">
                        <div class="comment-meta">
                            👤 <?php echo htmlspecialchars($comment['username']); ?>
                            <span>📅 <?php echo date('d/m/Y H:i', strtotime($comment['created_at'])); ?></span>
                        </div>
                        <div class="comment-content">
                            <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
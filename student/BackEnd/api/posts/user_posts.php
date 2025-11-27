<?php
include_once '../../config/database.php';
include_once '../../models/Post.php';
include_once '../../models/Reaction.php';
include_once '../../models/Comment.php';

$database = new Database();
$db = $database->getConnection();

$post = new Post($db);
$reaction = new Reaction($db);
$comment = new Comment($db);

$post->user_id = isset($_GET['user_id']) ? $_GET['user_id'] : die();

$stmt = $post->getUserPosts();
$num = $stmt->rowCount();

if($num > 0) {
    $posts_arr = array();
    $posts_arr["success"] = true;
    $posts_arr["posts"] = array();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $post_id = $row['id'];
        
        // Get reactions for this post
        $reactions = $reaction->getPostReactions($post_id);
        
        // Get comments for this post
        $comment_stmt = $comment->getPostComments($post_id);
        $comments_arr = array();
        while ($comment_row = $comment_stmt->fetch(PDO::FETCH_ASSOC)) {
            $comments_arr[] = $comment_row;
        }

        $post_item = array(
            "id" => $row['id'],
            "userId" => $row['user_id'],
            "content" => $row['content'],
            "media" => $row['media'],
            "mediaType" => $row['media_type'],
            "type" => $row['type'],
            "createdAt" => $row['created_at'],
            "author" => array(
                "firstName" => $row['first_name'],
                "lastName" => $row['last_name'],
                "profilePhoto" => $row['profile_photo'],
                "program" => $row['program'],
                "year" => $row['year']
            ),
            "reactions" => $reactions,
            "comments" => $comments_arr
        );

        array_push($posts_arr["posts"], $post_item);
    }

    http_response_code(200);
    echo json_encode($posts_arr);
} else {
    http_response_code(404);
    echo json_encode(array("success" => false, "message" => "No posts found"));
}
?>
<?php
class PostController {
    private $post;
    private $reaction;
    private $comment;
    
    public function __construct($db) {
        $this->post = new Post($db);
        $this->reaction = new Reaction($db);
        $this->comment = new Comment($db);
    }
    
    public function createPost($data) {
        if(!empty($data->userId) && (!empty($data->content) || !empty($data->media))) {
            $this->post->user_id = $data->userId;
            $this->post->content = $data->content ?? '';
            $this->post->media = $data->media ?? '';
            $this->post->media_type = $data->mediaType ?? null;
            $this->post->type = $data->type ?? 'text';

            if($this->post->create()) {
                return [
                    "success" => true,
                    "message" => "Post created successfully",
                    "postId" => $this->post->id
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "Unable to create post"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
    
    public function getAllPosts() {
        $stmt = $this->post->getAllPosts();
        $posts = $this->formatPosts($stmt);
        
        if(!empty($posts)) {
            return [
                "success" => true,
                "posts" => $posts
            ];
        } else {
            return [
                "success" => false,
                "message" => "No posts found"
            ];
        }
    }
    
    public function getUserPosts($user_id) {
        $this->post->user_id = $user_id;
        $stmt = $this->post->getUserPosts();
        $posts = $this->formatPosts($stmt);
        
        if(!empty($posts)) {
            return [
                "success" => true,
                "posts" => $posts
            ];
        } else {
            return [
                "success" => false,
                "message" => "No posts found"
            ];
        }
    }
    
    public function updatePost($data) {
        if(!empty($data->id) && !empty($data->userId) && (!empty($data->content) || !empty($data->media))) {
            $this->post->id = $data->id;
            $this->post->user_id = $data->userId;
            $this->post->content = $data->content ?? '';
            $this->post->media = $data->media ?? '';
            $this->post->media_type = $data->mediaType ?? null;
            $this->post->type = $data->type ?? 'text';

            if($this->post->update()) {
                return [
                    "success" => true,
                    "message" => "Post updated successfully"
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "Unable to update post"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
    
    public function deletePost($post_id, $user_id) {
        $this->post->id = $post_id;
        $this->post->user_id = $user_id;

        if($this->post->delete()) {
            return [
                "success" => true,
                "message" => "Post deleted successfully"
            ];
        } else {
            return [
                "success" => false,
                "message" => "Unable to delete post"
            ];
        }
    }
    
    public function reactToPost($data) {
        if(!empty($data->post_id) && !empty($data->reaction_type)) {
            $this->reaction->post_id = $data->post_id;
            $this->reaction->user_id = $data->user_id ?? 1;
            $this->reaction->reaction_type = $data->reaction_type;

            if($this->reaction->react()) {
                return [
                    "success" => true,
                    "message" => "Reaction added successfully"
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "Unable to add reaction"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
    
    public function addComment($data) {
        if(!empty($data->post_id) && !empty($data->text)) {
            $this->comment->post_id = $data->post_id;
            $this->comment->user_id = $data->user_id ?? 1;
            $this->comment->text = $data->text;

            if($this->comment->create()) {
                return [
                    "success" => true,
                    "message" => "Comment added successfully",
                    "commentId" => $this->comment->id
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "Unable to add comment"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
    
    private function formatPosts($stmt) {
        $posts = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $post_id = $row['id'];
            
            // Get reactions for this post
            $reactions = $this->reaction->getPostReactions($post_id);
            
            // Get comments for this post
            $comment_stmt = $this->comment->getPostComments($post_id);
            $comments = [];
            while ($comment_row = $comment_stmt->fetch(PDO::FETCH_ASSOC)) {
                $comments[] = $comment_row;
            }

            $posts[] = [
                "id" => $row['id'],
                "userId" => $row['user_id'],
                "content" => $row['content'],
                "media" => $row['media'],
                "mediaType" => $row['media_type'],
                "type" => $row['type'],
                "createdAt" => $row['created_at'],
                "author" => [
                    "firstName" => $row['first_name'],
                    "lastName" => $row['last_name'],
                    "profilePhoto" => $row['profile_photo'],
                    "program" => $row['program'],
                    "year" => $row['year']
                ],
                "reactions" => $reactions,
                "comments" => $comments
            ];
        }
        
        return $posts;
    }
}
?>
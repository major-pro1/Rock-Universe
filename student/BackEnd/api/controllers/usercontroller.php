<?php
class UserController {
    private $user;
    private $friend;
    
    public function __construct($db) {
        $this->user = new User($db);
        $this->friend = new Friend($db);
    }
    
    public function getProfile($user_id) {
        $this->user->id = $user_id;
        
        if($profile = $this->user->getProfile()) {
            return [
                "success" => true,
                "user" => $profile
            ];
        } else {
            return [
                "success" => false,
                "message" => "User not found"
            ];
        }
    }
    
    public function updateProfile($data) {
        if(!empty($data->id) && !empty($data->bio) && !empty($data->interests)) {
            $this->user->id = $data->id;
            $this->user->bio = $data->bio;
            $this->user->interests = $data->interests;
            $this->user->profile_photo = $data->profilePhoto ?? '';
            $this->user->cover_photo = $data->coverPhoto ?? '';

            if($this->user->updateProfile()) {
                return [
                    "success" => true,
                    "message" => "Profile updated successfully"
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "Unable to update profile"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
    
    public function getAllUsers($current_user_id) {
        $this->user->id = $current_user_id;
        $stmt = $this->user->getAllUsers();
        
        $users = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $users[] = $row;
        }
        
        return [
            "success" => true,
            "users" => $users
        ];
    }
    
    public function getUserFriends($user_id) {
        $this->friend->user_id = $user_id;
        $stmt = $this->friend->getUserFriends();
        
        $friends = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $friends[] = $row;
        }
        
        return [
            "success" => true,
            "friends" => $friends
        ];
    }
    
    public function sendFriendRequest($user_id, $friend_id) {
        $this->friend->user_id = $user_id;
        $this->friend->friend_id = $friend_id;

        if($this->friend->sendRequest()) {
            return [
                "success" => true,
                "message" => "Friend request sent successfully"
            ];
        } else {
            return [
                "success" => false,
                "message" => "Friend request already exists or unable to send request"
            ];
        }
    }
}
?>
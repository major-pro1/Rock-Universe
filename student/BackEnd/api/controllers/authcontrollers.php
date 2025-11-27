<?php
class AuthController {
    private $user;
    
    public function __construct($db) {
        $this->user = new User($db);
    }
    
    public function login($data) {
        if(!empty($data->firstName) && !empty($data->lastName) && !empty($data->program) && 
           !empty($data->studentNumber) && !empty($data->email) && !empty($data->password)) {
            
            $this->user->first_name = $data->firstName;
            $this->user->last_name = $data->lastName;
            $this->user->program = $data->program;
            $this->user->student_number = $data->studentNumber;
            $this->user->email = $data->email;
            $this->user->password = $data->password;

            if($this->user->login()) {
                return [
                    "success" => true,
                    "message" => "Login successful",
                    "token" => bin2hex(random_bytes(16)),
                    "user" => [
                        "id" => $this->user->id,
                        "firstName" => $this->user->first_name,
                        "lastName" => $this->user->last_name,
                        "program" => $this->user->program,
                        "year" => $this->user->year,
                        "email" => $this->user->email,
                        "profilePhoto" => $this->user->profile_photo,
                        "coverPhoto" => $this->user->cover_photo,
                        "bio" => $this->user->bio,
                        "interests" => $this->user->interests
                    ]
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "Invalid credentials"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
    
    public function register($data) {
        if(!empty($data->firstName) && !empty($data->lastName) && !empty($data->studentNumber) && 
           !empty($data->program) && !empty($data->year) && !empty($data->email) && !empty($data->password)) {
            
            $this->user->first_name = $data->firstName;
            $this->user->last_name = $data->lastName;
            $this->user->student_number = $data->studentNumber;
            $this->user->program = $data->program;
            $this->user->year = $data->year;
            $this->user->email = $data->email;
            $this->user->password = $data->password;

            if($this->user->register()) {
                return [
                    "success" => true,
                    "message" => "User registered successfully"
                ];
            } else {
                return [
                    "success" => false,
                    "message" => "User already exists with this name, email, or student number"
                ];
            }
        } else {
            return [
                "success" => false,
                "message" => "Missing required fields"
            ];
        }
    }
}
?>
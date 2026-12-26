<?php
    class post
    {
        public $message;
        public $date;
        public $poster_id;
        public $pinned;
        public $id;

        public function __construct(string $message_contents, string $message_date, int $poster_user_id, bool $is_pinned, int $post_id)
        {
            $this->message = $message_contents;
            $this->date = $message_date;
            $this->poster_id = $poster_user_id;
            $this->pinned = $is_pinned;
            $this->id = $post_id;
        }
    }
?>
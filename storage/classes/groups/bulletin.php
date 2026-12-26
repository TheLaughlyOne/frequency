<?php
    class bulletin
    {
        public $name;
        public $id;
        public $posts;
        public $status;

        public function __construct(string $bulletin_name, int $id, array $bulletin_posts, string $bulletin_status)
        {
            $this->name = $bulletin_name;
            $this->id = $id;
            $this->posts = $bulletin_posts;
            $this->status = $bulletin_status;
        }
    }
?>
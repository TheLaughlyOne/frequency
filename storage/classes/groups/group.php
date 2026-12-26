<?php
    class group
    {
        public $name;
        public $description;
        public $emblem;
        public $bulletins;
        public $roles;
        public $publicity;
        public $invites;
        public $default_roles;
        public $join_request_queue;
        public $id;

        public function __construct(string $group_name, string $group_description, string $group_emblem, array $group_bulletins, array $group_roles, string $group_publicity, array $invite_codes, array $default, array $join_requests, int $id)
        {
            $this->name = $group_name;
            $this->description = $group_description;
            $this->emblem = $group_emblem;
            $this->bulletins = $group_bulletins;
            $this->roles = $group_roles;
            $this->publicity = $group_publicity;
            $this->invites = $invite_codes;
            $this->default_roles = $default;
            $this->join_request_queue = $join_requests;
            $this->id = $id;
        }
    }
?>
<?php
    class role
    {
        public $name;
        public $id;
        public $members;
        public $accessible_bulletins;
        public $permissions;

        public function __construct(string $role_name, int $id, array $role_members, array $bulletins, $role_permissions)
        {
            $this->name = $role_name;
            $this->id = $id;
            $this->members = $role_members;
            $this->accessible_bulletins = $bulletins;
            $this->permissions = $role_permissions;
        }
    }
?>
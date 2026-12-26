<?php
    class permissions
    {
        public $access_group_settings;
        public $pin_bulletin_messages;
        public $edit_member_roles;
        public $manage_ranks_higher_than_itself;
        public $handle_join_requests;
        public $change_role_settings;
        public $change_bulletin_settings;
        public $delete_group;

        public function __construct(bool $managing, bool $pin, bool $member_role_edit, bool $higher_rank_managing, bool $join_request_handler, bool $role_settings_edit, bool $bulletin_settings_edit, bool $delete)
        {
            $this->access_group_settings = $managing;
            $this->pin_bulletin_messages = $pin;
            $this->edit_member_roles = $member_role_edit;
            $this->manage_ranks_higher_than_itself = $higher_rank_managing;
            $this->handle_join_requests = $join_request_handler;
            $this->change_role_settings = $role_settings_edit;
            $this->change_bulletin_settings = $bulletin_settings_edit;
            $this->delete_group = $delete;
        }
    }
?>
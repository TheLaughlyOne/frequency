<?php
    function compare_rank($initiator, $compared, $initiator_id, $compared_id, $group)
    {
        authenticate_group_member($group, json_encode($initiator), $initiator_id);
        authenticate_group_member($group, json_encode($compared), $compared_id);

        $comparison_operands = array($initiator, $compared);
        $highest_ranks = array();
        $OWNER_CONSTANT = 0;

        for ($i=0; $i<count($comparison_operands); $i++)
        {
            $comparison_operand = $comparison_operands[$i];
            $highest_ranked = 255;
            
            for ($j=0; $j<count($comparison_operand); $j++)
            {
                $role = $comparison_operand[$j];
                $role_rank = $group->roles->$role->id;

                if ($role_rank < $highest_ranked)
                {
                    $highest_ranked = $role_rank;
                }
            }

            if ($i == 0)
            {
                if (authenticate_group_permission($group, json_encode($initiator), $initiator_id, "manage_ranks_higher_than_itself"))
                {
                    $highest_ranks['initiator'] = $OWNER_CONSTANT;
                }
                else
                {
                    $highest_ranks['initiator'] = $highest_ranked;
                }
            }
            else if ($i == 1)
            {
                $highest_ranks['compared'] = $highest_ranked;
            }
        }
        return $highest_ranks;
    }
?>
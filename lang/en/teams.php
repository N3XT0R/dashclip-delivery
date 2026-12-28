<?php

declare(strict_types=1);

return [
    'fields' => [
        'name' => 'Team name',
        'display_name' => 'Shared submitter name',
        'display_name_helper' => 'Optional, for example "The Miller family". Channels see this name for videos uploaded by any member of the team.',
        'use_shared_name' => 'Use the shared name for all members',
        'use_shared_name_helper' => 'When switched off, channels see each member\'s own submitter name.',
        'take_over_videos' => '{1} Move my existing video into this team|[2,*] Move my existing :count videos into this team',
        'take_over_videos_helper' => 'Moved videos belong to the team and are distributed through its channels. In the video list and the statistics, everyone still sees only their own videos. New uploads land in this team from now on.',
    ],
    'register' => [
        'label' => 'Create team',
    ],
    'members' => [
        'navigation_label' => 'Team members',
        'title' => 'Team members',
        'personal_heading' => 'No shared team yet',
        'personal_description' => 'To invite family members or other people by email, create a team first, for example "The Miller family". Uploads then land in that team.',
        'invitations_heading' => 'Open invitations',
        'no_invitations' => 'No open invitations.',
        'invitation_expires' => 'valid until :date',
        'columns' => [
            'name' => 'Name',
            'email' => 'E-mail',
            'role' => 'Role',
        ],
        'roles' => [
            'owner' => 'Owner',
            'member' => 'Member',
        ],
    ],
    'actions' => [
        'invite' => 'Invite member',
        'leave' => 'Leave team',
        'transfer' => 'Hand over ownership',
        'transfer_description' => 'This person will manage the team, its members and channels from then on. You stay a member and cannot undo this yourself.',
        'remove' => 'Remove',
        'revoke' => 'Revoke',
        'delete' => 'Delete team',
        'delete_description' => 'Only teams without videos can be deleted. Your uploads then land in your personal area again.',
    ],
    'notifications' => [
        'invited' => 'Invitation sent to :email',
        'joined' => 'You joined the team :team',
        'left' => 'You left the team :team',
        'transferred' => ':name now owns the team',
        'removed' => ':name was removed from the team',
        'deleted' => 'Team deleted',
    ],
    'errors' => [
        'owner_only' => 'Only the team owner can do this.',
        'owner_stays' => 'The owner cannot leave or be removed from the team.',
        'already_member' => 'This address already belongs to a team member.',
        'invitation_invalid' => 'This invitation is no longer valid. Ask the team owner for a new one.',
        'invitation_other_account' => 'This invitation was sent to another e-mail address. Sign in with that address to accept it.',
        'personal_team' => 'Your personal team cannot be deleted.',
        'personal_team_invite' => 'Nobody can be invited into your personal area. Create a team for that.',
        'transfer_to_member' => 'Ownership can only go to a member of a shared team.',
        'has_videos' => 'The team still has videos and cannot be deleted.',
    ],
    'mail' => [
        'subject' => 'Invitation to the team :team',
        'heading' => 'Join :team',
        'intro_by' => ':name invites you to the team :team.',
        'intro' => 'You are invited to the team :team.',
        'explanation' => 'Team members submit their videos together through the channels of the team, each with their own sign-in. If you have no account yet, register with this e-mail address first.',
        'button' => 'Accept invitation',
        'expires' => 'The invitation is valid until :date.',
        'signature' => 'Best regards, your :app team',
    ],
];

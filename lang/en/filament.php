<?php

declare(strict_types=1);

return [
    'general' => [
        'actions' => [
            'upload' => 'Upload Video',
        ],
    ],
    'channel_application' => [
        'title' => 'Request Access to Channel Videos',
        'navigation_label' => 'Request Access',
        'navigation_group' => __('nav.channel_owner'),
        'table' => [
            'record_title' => 'History of Channel Access Applications',
            'columns' => [
                'channel' => 'Channel',
                'status' => 'Status',
                'reject_reason' => 'Rejection Reason',
                'submitted_at' => 'Submitted at',
                'updated_at' => 'Updated at',
                'channel_unknown' => 'New Channel Request',
            ],
            'actions' => [
                'view' => [
                    'label' => 'View Application',
                    'modal_heading' => 'Channel Access Application Details',
                ],
            ],
        ],
        'form' => [
            'about_title' => 'Benefits of Optional Registration',
            'about_intro' => 'By registering for free as a channel operator, you gain extra security and'
                .' control for your channel offers—without changing your current'
                .' workflow.',
            'about_benefit_security_title' => 'More Security',
            'about_benefit_security' => 'Only registered and logged-in channel operators can use exclusive'
                .' offer links, providing even better protection against unauthorized'
                .' access.',
            'about_benefit_control_title' => 'Full Control',
            'about_benefit_control' => 'Your user account is directly linked to your channel. You can securely'
                .' manage all offers and keep track of every action.',
            'about_benefit_portal_title' => 'Everything at a Glance',
            'about_benefit_portal' => 'All videos assigned to you are not only sent by email offers, but are'
                .' also clearly and conveniently available at any time in your personal'
                .' portal. There you can manage, download, and check the status of all'
                .' your clips.',
            'about_benefit_remain_title' => 'Voluntary & Flexible',
            'about_benefit_remain' => 'Registration is voluntary, and your previous access via email link'
                .' remains fully available.',
            'about_footer' => 'Access is granted after a short review. You will then have access to all'
                .' current and future offers for your channel.',
            'request_other_channel' => 'My channel is not in the list',
            'channel_label' => 'Select an existing channel',
            'new_channel_section_label' => 'Details for new channel',
            'new_channel_name_label' => 'Channel name',
            'new_channel_name_placeholder' => 'Please enter the full name of your requested channel',
            'new_channel_creator_name_label' => 'Operator name',
            'new_channel_creator_name_placeholder' => 'Name of the responsible person or organization',
            'new_channel_email_label' => 'Contact email',
            'new_channel_email_placeholder' => 'Enter the email address for the channel',
            'new_channel_youtube_name_label' => 'YouTube channel (optional)',
            'new_channel_youtube_name_placeholder' => 'YouTube channel name (optional)',
            'note_label' => 'Reason',
            'reject_reason_label' => 'Rejection reason',
            'note_placeholder' => 'Please briefly explain why you need access to the videos in this channel.',
            'submit' => 'Submit application',
            'status_title' => 'Application already submitted for :channel',
            'status_message' => 'You have already submitted an application for this channel. Status: :status',
            'status_note' => 'Please wait until your application is processed. We will contact you as soon as'
                .' possible.',
            'submitted_at' => 'Submitted on:',
            'choose_channel' => 'Choose a channel',
        ],
        'status' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ],
        'messages' => [
            'success' => [
                'application_submitted' => 'Application submitted!',
            ],
            'error' => [
                'already_applied' => 'You have already submitted an application for this channel.',
                'no_channels' => 'No channels available for application.',
            ],
        ],
    ],
    'admin_channel_application' => [
        'navigation_label' => 'Channel Access Applications',
        'navigation_group' => __('nav.channels'),
        'table' => [
            'columns' => [
                'applicant' => 'Applicant',
                'user_email' => 'User Email',
                'channel' => 'Channel',
                'status' => 'Status',
                'submitted_at' => 'Submitted at',
                'updated_at' => 'Updated at',
            ],
        ],
        'form' => [
            'fields' => [
                'user_email' => 'User Email',
                'note' => 'Note',
                'reason' => 'Reason',
                'new_channel' => 'New Channel',
                'new_channel_name_label' => 'Channel name',
                'new_channel_creator_name_label' => 'Operator name',
                'new_channel_email_label' => 'Contact email',
                'new_channel_youtube_name_label' => 'YouTube channel (optional)',
            ],
            'sections' => [
                'existing_channel' => 'Existing Channel',
                'new_channel' => 'New Channel',
            ],
        ],
        'status' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ],
    ],
    'relation_manager' => [
        'channels' => [
            'title' => 'Assigned Channels',
        ]
    ],
    'user_revoke_channel_access' => [
        'label' => 'Revoke Channel Access',
        'success_notification_title' => 'Channel access has been revoked',
    ],
    'video_resource' => [
        'model_label' => 'Video',
        'plural_model_label' => 'Videos',
        'view' => [
            'fields' => [
                'video_preview' => 'Preview',
                'original_name' => 'Video Title',
                'original_name_description' => 'My uploaded Clips',
                'bundle_key' => 'Bundle',
                'preferred_channel' => 'Preferred channel',
                'blurred' => 'Number plates',
                'blurred_state' => 'Blurred, the original is kept. Automatic detection offers no guarantee.',
                'created_at' => 'Uploaded on',
                'available_assignments_count' => 'Available Offers',
                'expired_assignments_count' => 'Expired Offers',
                'status' => 'Offers Status',
                'duration' => 'Duration',
                'duration_tooltip' => 'Total video length',
                'note' => 'Comment from the Channel Owner',
                'processing_status' => 'Processing Status',
                'preview' => 'Preview',
                'view_type' => 'View Type',
                'view_details' => 'View Details',
            ],
            'messages' => [
                'no_videos' => 'No videos available.',
                'table_description' => 'This table shows all videos that have been uploaded and assigned to you.',
                'version_switched' => 'The :version is handed out from now on.',
                'version_not_switchable' => 'This video has no second version any more.',
                'not_deletable' => 'The video can no longer be deleted because it has meanwhile been offered'
                    .' to a channel.',
            ],
        ],
    ],
    'video_upload' => [
        'navigation_label' => 'Video Upload',
        'navigation_group' => __('nav.media'),
        'subheading' => 'Upload your videos here. We will notify you once processing is complete.',
        'title' => 'Upload videos',
        'form' => [
            'fields' => [
                'file' => 'Select video file',
                'duration' => 'Duration (seconds)',
                'start_sec' => 'Start time (seconds)',
                'end_sec' => 'End time (seconds)',
                'upload_hint' => 'The time fields will automatically unlock once a video has been uploaded.',
                'upload_hint_state' => 'The time fields will automatically unlock once a video has been uploaded.',
                'note' => 'Note',
                'bundle_key' => 'Bundle ID',
                'bundle_key_helper_text' => 'Optional: Use the same bundle ID for videos that belong together.'
                    .' They will be sent to the same channel as a group, so multiple'
                    .' perspectives or parts of one connected story can be combined.',
                'role' => 'Role',
                'role_helper_text' => 'Optional: Specifies the camera position or perspective of the video,'
                    .' e.g., Front (F) or Rear (R).',
                'preferred_channel' => 'Preferred channel',
                'preferred_channel_helper_text' => 'Optional: pick the channel we should offer your video to'
                    .' first. If that does not work out, because the channel is not'
                    .' accepting videos or has reached its weekly limit, the regular'
                    .' distribution takes over.',
                'censor_hint' => 'Number plates that are found are blurred before the video is passed on. '
                    . 'The original is kept. Whoever owns the team can switch this off in the profile '
                    . 'under "Settings".',
            ],
            'messages' => [
                'success' => [
                    'process_started' => 'Video upload process has started! You will receive an email'
                        .' notification once the processing is complete.',
                ],
            ],
            'components' => [
                // Additional form components can be defined here
            ],
        ],
    ],
    'admin' => [
        'navigation' => [
            'content' => 'Content',
            'media' => 'Media',
            'settings' => 'Settings',
            'system' => 'System',
        ],
        'labels' => [
            'applicant_name' => 'Submitter name',
            'assignment' => 'Assignment',
            'assignment_id' => 'Assignment ID',
            'assignments' => 'Assignments',
            'offer_round' => 'Round',
            'batch' => 'Batch',
            'batches' => 'Batches',
            'bounced' => 'Bounced',
            'bounced_at' => 'Bounced at',
            'cast_type' => 'Cast Type',
            'channel' => 'Channel',
            'channels' => 'Channels',
            'clicked_at' => 'Clicked at',
            'clip_id' => 'Clip ID',
            'clips' => 'Clips',
            'config' => 'Config',
            'configs' => 'Configs',
            'content' => 'Content',
            'created' => 'Created',
            'creator' => 'Creator',
            'deleted' => 'deleted',
            'direction' => 'Direction',
            'disk' => 'Disk',
            'download' => 'Download',
            'downloaded_at' => 'Downloaded at',
            'downloads' => 'Downloads',
            'dropbox' => 'Dropbox',
            'dropbox_connect' => 'Connect Dropbox',
            'email' => 'Email',
            'email_address' => 'Email address',
            'last_login' => 'Last login',
            'last_login_reminder' => 'Last inactivity reminder',
            'no_login_reminder' => 'No reminder yet',
            'never_logged_in' => 'No login recorded',
            'email_content' => 'Email Content',
            'end' => 'End',
            'end_time' => 'End Time',
            'ext' => 'Ext',
            'expired' => 'Expired',
            'file_name' => 'File name',
            'from' => 'from',
            'headers' => 'Headers',
            'locale' => 'Language',
            'locale_system_default' => 'System default',
            'mail_log' => 'Mail Log',
            'meta' => 'Meta',
            'note' => 'Note',
            'offer_link_clicks' => 'Offer Link Clicks',
            'open' => 'Open',
            'open_offer' => 'Open Offer',
            'owner' => 'Owner',
            'page' => 'Page',
            'pages' => 'Pages',
            'password' => 'Password',
            'pause_video_reception' => 'Pause video reception',
            'show_on_homepage' => 'Show on homepage',
            'paused_video_reception' => 'Paused video reception',
            'blurred' => 'Number plates blurred',
            'blurred_no' => 'No, untouched version',
            'blurred_yes' => 'Yes, the original is kept alongside',
            'preferred_channel' => 'Preferred channel',
            'preview' => 'Preview',
            'recipient' => 'Recipient',
            'replied_at' => 'Replied at',
            'reset_password' => 'Reset Password',
            'roles' => 'Roles',
            'section' => 'Section',
            'sent' => 'Sent',
            'sent_at' => 'Sent at',
            'show_email_content' => 'Show Email Content',
            'size' => 'Size',
            'start' => 'Start',
            'start_time' => 'Start Time',
            'status' => 'Status',
            'subject' => 'Subject',
            'submitted_account' => 'Submitter account',
            'submitted_by' => 'Submitted by',
            'team' => 'Team',
            'teams' => 'Teams',
            'to' => 'until',
            'user' => 'User',
            'user_agent' => 'User Agent',
            'value' => 'Value',
            'verified' => 'Verified',
            'via_preferred_channel' => 'Preferred channel',
            'video' => 'Video',
            'video_name' => 'Video Name',
            'videos' => 'Videos',
            'weekly_quota' => 'Weekly quota',
        ],
        'messages' => [
            'config_save_failed_title' => 'Save failed',
            'config_save_failed_body' => 'The configuration could not be saved. Please check your input.',
            'empty_email_content' => 'No content available',
            'password_helper' => 'If you leave this empty, a random password will be generated.',
            'password_reset_to' => 'Password reset to ":password"',
        ],
    ],
    'standard' => [
        'profile' => [
            'label' => 'Profile',
        ],
        'channel_team' => [
            'navigation_label' => 'Channels',
            'model_label' => 'Channel assignment',
            'plural_model_label' => 'Channel assignments',
            'record_title' => 'Channels',
            'fields' => [
                'name' => 'Name',
                'youtube_channel' => 'YouTube channel',
                'quota' => 'Quota (videos/week)',
            ],
        ],
        'video_assignments' => [
            'title' => 'Assignments',
            'columns' => [
                'channel' => 'Channel',
                'status' => 'Status',
                'valid_until' => 'Valid until',
                'download_status' => 'Download status',
            ],
            'descriptions' => [
                'channel' => 'Target channel for this offer',
                'expires_at' => 'Offer link expires',
            ],
            'filters' => [
                'status' => 'Filter status',
            ],
            'options' => [
                'queued' => 'Open',
                'notified' => 'Available',
                'picked_up' => 'Accepted',
                'rejected' => 'Returned',
                'expired' => 'Expired',
            ],
            'empty' => [
                'heading' => 'No assignments available',
                'description' => 'Once this video is distributed, you will see all offers here.',
            ],
            'download' => [
                'returned' => 'Returned',
                'expired' => 'Expired',
                'downloaded_at' => 'Downloaded at :date',
                'not_downloaded' => 'Not downloaded yet',
            ],
        ],
    ],
];

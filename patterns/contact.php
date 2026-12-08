<?php
bx_pattern( 'contact', [
	'title' => 'Contact', 'type' => 'section',
	'description' => 'Two columns: contact details and a Bricks form (name, email, message) that emails the site admin. Check the form actions and spam protection before going live.',
	'classes' => [ 'bxp-contact__grid' => bxp_grid( 2, 1, 1, 'clamp(2rem, 5vw, 4rem)' ), 'bxp-contact__intro' => [ '_direction' => 'column', '_rowGap' => '0.75rem' ] ],
	'build' => fn() => [ 'name' => 'section', 'label' => 'Contact', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-section' ] ], 'children' => [ [ 'name' => 'container', 'children' => [
		[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-contact__grid' ] ], 'children' => [
			[ 'name' => 'block', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-contact__intro' ] ], 'children' => [ bxp_h( 'Get in touch' ), bxp_p( 'Say who answers and how fast. Add a phone number or address if people use them.' ) ] ],
			[ 'name' => 'form', 'settings' => [
				'fields' => [
					[ 'id' => 'bxpnam', 'type' => 'text', 'label' => 'Name', 'placeholder' => '', 'required' => true ],
					[ 'id' => 'bxpeml', 'type' => 'email', 'label' => 'Email', 'placeholder' => '', 'required' => true ],
					[ 'id' => 'bxpmsg', 'type' => 'textarea', 'label' => 'Message', 'placeholder' => '', 'required' => true ],
				],
				'actions' => [ 'email' ], 'emailTo' => 'admin_email', 'emailSubject' => 'Website enquiry', 'emailContent' => '{{all_fields}}',
				'successMessage' => 'Thanks, your message was sent. We will reply soon.', 'submitButtonText' => 'Send message',
			] ],
		] ],
	] ] ] ],
] );

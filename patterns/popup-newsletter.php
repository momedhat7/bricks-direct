<?php
bx_pattern( 'popup-newsletter', [
	'title' => 'Newsletter popup', 'type' => 'popup',
	'description' => 'Popup template with a one-field signup form. Created as a draft with no conditions and no trigger, with a "No thanks" close button (Escape and the backdrop close it too): add conditions, then open it from a button (interaction: show, target popup) or a page-load trigger with a limit.',
	'classes' => [ 'bxp-popup' => [ '_padding' => bxp_box( 'clamp(1.5rem, 4vw, 2.5rem)', 'clamp(1.5rem, 4vw, 2.5rem)' ), '_widthMax' => '32rem', '_rowGap' => '0.75rem', '_direction' => 'column' ] ],
	'template_settings' => [ 'popupLimitSessionStorage' => '1' ],
	'build' => fn() => [ 'name' => 'block', 'label' => 'Newsletter', 'settings' => [ '_cssGlobalClasses' => [ 'bxp-popup' ] ], 'children' => [
		bxp_h( 'Get the next update by email' ), bxp_p( 'Say how often you send and what is in it. No spam promise only if you keep it.', 'bxp-text' ),
		[ 'name' => 'form', 'settings' => [ 'fields' => [ [ 'id' => 'bxpnem', 'type' => 'email', 'label' => 'Email', 'placeholder' => '', 'required' => true ] ], 'actions' => [ 'email' ], 'emailTo' => 'admin_email', 'emailSubject' => 'Newsletter signup', 'emailContent' => '{{all_fields}}', 'successMessage' => 'Thanks, you are on the list.', 'submitButtonText' => 'Sign up' ] ],
		/* a visible close control: a real <button> (Academy: an Icon is not keyboard-reachable; a Button without a link renders a span) */
		[ 'name' => 'button', 'settings' => [ 'text' => 'No thanks', 'tag' => 'button', '_cssGlobalClasses' => [ 'bxp-link' ],
			'_interactions' => [ [ 'id' => 'bxpcls', 'trigger' => 'click', 'action' => 'hide', 'target' => 'custom', 'targetSelector' => '.brx-popup' ] ] ] ],
	] ],
] );

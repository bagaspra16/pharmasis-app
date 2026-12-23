<?php

namespace Tests\Feature;

use Tests\TestCase;

class InteractionWorkspaceTest extends TestCase
{
    public function test_workspace_renders_reference_coverage_and_no_false_safety_label(): void
    {
        $this->get('/interactions')->assertOk()
            ->assertSee('Medicine interactions')
            ->assertSee('Interaction findings')
            ->assertSee('Unverified inference')
            ->assertSee('Label-text match')
            ->assertSee('Risk not established')
            ->assertSee('This reference review cannot establish that a combination is safe')
            ->assertSee('Review not completed')
            ->assertDontSee('No Significant Interactions Detected');
    }
}

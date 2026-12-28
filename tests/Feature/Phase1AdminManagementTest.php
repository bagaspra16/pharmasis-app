<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\ClinicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Phase1AdminManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_search_filters_and_paginate_at_six(): void
    {
        $admin = User::factory()->superAdmin()->create();
        User::factory()->count(7)->create(['name' => 'Synthetic Test Directory']);
        $this->actingAs($admin)->get(route('admin.users.index', ['q'=>'Synthetic Test Directory', 'role'=>'patient', 'lang'=>'en']))
            ->assertOk()->assertViewHas('users', fn ($records) => $records->total() === 7 && $records->count() === 6)
            ->assertSee('User directory')->assertSee('Next')->assertSee('management-grid', false);
        $this->get(route('admin.users.index', ['q'=>'Synthetic Test Directory', 'role'=>'patient', 'page'=>2]))
            ->assertOk()->assertViewHas('users', fn ($records) => $records->count() === 1);
        $this->get(route('admin.users.index', ['q'=>'Synthetic Test Directory', 'role'=>'clinician']))
            ->assertOk()->assertViewHas('users', fn ($records) => $records->total() === 0);
    }

    public function test_verification_filters_and_audit_tab_exclude_private_metadata(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $user = User::factory()->create();
        $profile = new ClinicianProfile(['user_id'=>$user->id,'legal_name'=>'Synthetic Queue Person','profession'=>'doctor','jurisdiction'=>'ID','is_synthetic'=>true]);
        $profile->verification_status = ClinicianProfile::STATUS_PENDING;
        $profile->save();
        AuditEvent::create(['event_type'=>'clinician.verification','outcome'=>'allowed','metadata'=>['private'=>'DO-NOT-SHOW-AUDIT-METADATA'],'created_at'=>now(),'actor_user_id'=>$admin->id]);
        $this->actingAs($admin)->get(route('admin.verifications.index',['q'=>'Synthetic Queue Person','status'=>'pending']))
            ->assertOk()->assertViewHas('profiles', fn ($records) => $records->total() === 1)->assertSee('Synthetic Queue Person');
        $this->get(route('admin.verifications.index',['q'=>'Synthetic Queue Person','status'=>'verified']))
            ->assertOk()->assertViewHas('profiles', fn ($records) => $records->total() === 0);
        $this->get(route('admin.verifications.index',['tab'=>'audit','lang'=>'en']))->assertOk()
            ->assertViewHas('tab','audit')->assertSee('Audit log')->assertDontSee('DO-NOT-SHOW-AUDIT-METADATA');
        $this->actingAs($user)->get(route('admin.verifications.index',['tab'=>'audit']))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
    }
}

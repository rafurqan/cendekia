<?php

namespace App\Services;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RecordAccessService
{
    public function isPlatformAdmin(?User $user): bool
    {
        return $user?->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Admin->value]) ?? false;
    }

    public function userInstitutionId(?User $user): ?string
    {
        $profile = $user?->profileable;
        $institutionId = data_get($profile, 'institution_id');

        return filled($institutionId) ? (string) $institutionId : null;
    }

    public function canAccessInstitution(?User $user, ?string $institutionId): bool
    {
        if (! $user instanceof User || blank($institutionId)) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $this->userInstitutionId($user) === (string) $institutionId;
    }

    public function canViewStudent(?User $user, Student $student): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        $profile = $user->profileable;

        if ($profile instanceof Student && $profile->is($student)) {
            return true;
        }

        if ($this->userProfileMatches($user, $student)) {
            return true;
        }

        return $user->can(PermissionName::StudentsView->value)
            && $this->canAccessInstitution($user, $student->institution_id);
    }

    public function canManageStudent(?User $user, Student $student): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $user->can(PermissionName::StudentsUpdate->value)
            && $this->canAccessInstitution($user, $student->institution_id);
    }

    public function canViewTeacher(?User $user, Teacher $teacher): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        $profile = $user->profileable;

        if ($profile instanceof Teacher && $profile->is($teacher)) {
            return true;
        }

        if ($this->userProfileMatches($user, $teacher)) {
            return true;
        }

        return $user->can(PermissionName::TeachersView->value)
            && $this->canAccessInstitution($user, $teacher->institution_id);
    }

    public function canManageTeacher(?User $user, Teacher $teacher): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $user->can(PermissionName::TeachersUpdate->value)
            && $this->canAccessInstitution($user, $teacher->institution_id);
    }

    public function canViewStaffProfile(?User $user, StaffProfile $staff): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        $profile = $user->profileable;

        if ($profile instanceof StaffProfile && $profile->is($staff)) {
            return true;
        }

        if ($this->userProfileMatches($user, $staff)) {
            return true;
        }

        return $user->can(PermissionName::StaffView->value)
            && $this->canAccessInstitution($user, $staff->institution_id);
    }

    public function canManageStaffProfile(?User $user, StaffProfile $staff): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $user->can(PermissionName::StaffUpdate->value)
            && $this->canAccessInstitution($user, $staff->institution_id);
    }

    public function canViewClassroom(?User $user, Classroom $classroom): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $user->can(PermissionName::AcademicView->value)
            && $this->canAccessInstitution($user, $classroom->institution_id);
    }

    public function canViewPpdbRegistration(?User $user, PpdbRegistration $registration): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $user->can(PermissionName::PpdbView->value)
            && $this->canAccessInstitution($user, $registration->institution_id);
    }

    public function canManageInstitution(?User $user, ?string $institutionId): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        if ($this->isPlatformAdmin($user)) {
            return true;
        }

        return $user->can(PermissionName::AcademicManage->value)
            && $this->canAccessInstitution($user, $institutionId);
    }

    public function canManageClassroom(?User $user, Classroom $classroom): bool
    {
        return $this->canManageInstitution($user, $classroom->institution_id);
    }

    public function canManageAcademicPeriod(?User $user, AcademicPeriod $period): bool
    {
        return $this->canManageInstitution($user, $period->institution_id);
    }

    public function canManageAcademicPeriods(?User $user, AcademicPeriod ...$periods): bool
    {
        if ($periods === []) {
            return false;
        }

        foreach ($periods as $period) {
            if (! $this->canManageAcademicPeriod($user, $period)) {
                return false;
            }
        }

        return true;
    }

    protected function userProfileMatches(User $user, Model $profile): bool
    {
        return (string) $user->getAttribute('profileable_type') === $profile->getMorphClass()
            && (string) $user->getAttribute('profileable_id') === (string) $profile->getKey();
    }
}

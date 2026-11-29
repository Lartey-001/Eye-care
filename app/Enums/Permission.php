<?php

namespace App\Enums;

/**
 * Fine-grained administrative abilities.
 *
 * Code checks these permissions rather than role names, so the client can later split
 * administrative duties between roles (decision D-05) by changing seed data only.
 * Client access to their own records is governed by policies (ownership), not permissions.
 */
enum Permission: string
{
    case ViewAnyBooking = 'bookings.view-any';
    case UpdateBooking = 'bookings.update';
    case ReviewBooking = 'bookings.review';
    case ScheduleBooking = 'bookings.schedule';
    case AssignStaff = 'bookings.assign-staff';
    case CompleteBooking = 'bookings.complete';
    case RecordOutcomes = 'outcomes.record';
    case ManageClients = 'clients.manage';
    case ManageOrganisations = 'organisations.manage';
    case ManageStaff = 'staff.manage';
    case ManageServices = 'services.manage';
    case ManageGallery = 'gallery.manage';
    case PublishGallery = 'gallery.publish';
    case ViewReports = 'reports.view';
    case ViewAuditLog = 'audit.view';
    case ManageSettings = 'settings.manage';
    case ManageTemplates = 'templates.manage';
    case ManageUsers = 'users.manage';
}

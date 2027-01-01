<?php

namespace App\Domains\ActivityLogs\Enums;

/** What an entry says that somebody did. The part before the dot is the module. */
enum ActivityAction: string
{
    case AccountLoggedIn = 'account.logged_in';
    case AccountLoggedOut = 'account.logged_out';
    case AccountLoginFailed = 'account.login_failed';
    case AccountLoginBlocked = 'account.login_blocked';
    case AccountResetLinkAsked = 'account.reset_link_asked';
    case AccountPasswordReset = 'account.password_reset';
    case AccountPasswordChanged = 'account.password_changed';
    case AccountFirstPasswordChosen = 'account.first_password_chosen';
    case AccountProfileChanged = 'account.profile_changed';

    case PatientsAdded = 'patients.added';
    case PatientsChanged = 'patients.changed';
    case PatientsStatusChanged = 'patients.status_changed';
    case PatientsAddressAdded = 'patients.address_added';
    case PatientsAddressChanged = 'patients.address_changed';
    case PatientsAddressRemoved = 'patients.address_removed';
    case PatientsLinked = 'patients.linked';
    case PatientsUnlinked = 'patients.unlinked';
    case PatientsNotDuplicate = 'patients.not_duplicate';
    case PatientsExported = 'patients.exported';
    case PatientsImported = 'patients.imported';

    case RemindersAdded = 'reminders.added';
    case RemindersChanged = 'reminders.changed';
    case RemindersSent = 'reminders.sent';
    case RemindersNotSent = 'reminders.not_sent';
    case RemindersReplyRecorded = 'reminders.reply_recorded';
    case RemindersClosed = 'reminders.closed';
    case RemindersSettingsChanged = 'reminders.settings_changed';

    case GpRequestsCreated = 'gp_requests.created';
    case GpRequestsChanged = 'gp_requests.changed';
    case GpRequestsSent = 'gp_requests.sent';
    case GpRequestsEmailFailed = 'gp_requests.email_failed';
    case GpRequestsDecisionSaved = 'gp_requests.decision_saved';
    case GpRequestsDecisionCorrected = 'gp_requests.decision_corrected';
    case GpRequestsPatientTold = 'gp_requests.patient_told';

    case OrdersEntered = 'orders.entered';
    case OrdersChanged = 'orders.changed';
    case OrdersDispensingStarted = 'orders.dispensing_started';
    case OrdersDispensingFinished = 'orders.dispensing_finished';

    case MedicinesAdded = 'medicines.added';
    case MedicinesChanged = 'medicines.changed';

    case InventoryStockAdded = 'inventory.stock_added';
    case InventoryStockTaken = 'inventory.stock_taken';
    case InventoryStockCorrected = 'inventory.stock_corrected';
    case InventoryBatchChanged = 'inventory.batch_changed';
    case InventorySettingsChanged = 'inventory.settings_changed';

    case DeliveriesCreated = 'deliveries.created';
    case DeliveriesChanged = 'deliveries.changed';
    case DeliveriesCancelled = 'deliveries.cancelled';
    case DeliveriesPickedUp = 'deliveries.picked_up';
    case DeliveriesDelivered = 'deliveries.delivered';
    case DeliveriesDeliveredToNeighbour = 'deliveries.delivered_to_neighbour';
    case DeliveriesCancelledByRider = 'deliveries.cancelled_by_rider';

    case PackagesPacked = 'packages.packed';
    case PackagesBarcodeChanged = 'packages.barcode_changed';

    case DeliveryListsCreated = 'delivery_lists.created';
    case DeliveryListsDeliveriesAdded = 'delivery_lists.deliveries_added';
    case DeliveryListsDeliveryRemoved = 'delivery_lists.delivery_removed';

    case ScheduleRiderAssigned = 'schedule.rider_assigned';
    case ScheduleRiderChanged = 'schedule.rider_changed';
    case ScheduleRiderRemoved = 'schedule.rider_removed';

    case FailedDeliveriesRecorded = 'failed_deliveries.recorded';
    case FailedDeliveriesRescheduled = 'failed_deliveries.rescheduled';
    case FailedDeliveriesReturnStarted = 'failed_deliveries.return_started';

    case ReturnsBroughtBack = 'returns.brought_back';
    case ReturnsConfirmed = 'returns.confirmed';

    case RidersAdded = 'riders.added';
    case RidersChanged = 'riders.changed';
    case RidersMadeActive = 'riders.made_active';
    case RidersMadeInactive = 'riders.made_inactive';
    case RidersPinReset = 'riders.pin_reset';

    case UsersAdded = 'users.added';
    case UsersInvited = 'users.invited';
    case UsersChanged = 'users.changed';
    case UsersRoleChanged = 'users.role_changed';
    case UsersMadeActive = 'users.made_active';
    case UsersMadeInactive = 'users.made_inactive';
    case UsersLoginUnblocked = 'users.login_unblocked';
    case UsersPermissionsChanged = 'users.permissions_changed';

    case SettingsSurgeryAdded = 'settings.surgery_added';
    case SettingsSurgeryChanged = 'settings.surgery_changed';
    case SettingsGpAdded = 'settings.gp_added';
    case SettingsGpChanged = 'settings.gp_changed';
    case SettingsMessagesChanged = 'settings.messages_changed';

    public function module(): ActivityModule
    {
        return ActivityModule::from(strstr($this->value, '.', true));
    }

    public function label(): string
    {
        return match ($this) {
            self::AccountLoggedIn => 'Logged in',
            self::AccountLoggedOut => 'Logged out',
            self::AccountLoginFailed => 'Failed login',
            self::AccountLoginBlocked => 'Login blocked',
            self::AccountResetLinkAsked => 'Asked for a reset link',
            self::AccountPasswordReset => 'Reset password',
            self::AccountPasswordChanged => 'Changed password',
            self::AccountFirstPasswordChosen => 'Chose first password',
            self::AccountProfileChanged => 'Changed own profile',
            self::PatientsAdded => 'Added patient',
            self::PatientsChanged => 'Changed patient',
            self::PatientsStatusChanged => 'Changed status',
            self::PatientsAddressAdded => 'Added address',
            self::PatientsAddressChanged => 'Changed address',
            self::PatientsAddressRemoved => 'Removed address',
            self::PatientsLinked => 'Linked records',
            self::PatientsUnlinked => 'Undid link',
            self::PatientsNotDuplicate => 'Marked as not a duplicate',
            self::PatientsExported => 'Exported patients',
            self::PatientsImported => 'Imported patients',
            self::RemindersAdded => 'Added reminder',
            self::RemindersChanged => 'Changed reminder',
            self::RemindersSent => 'Sent reminder',
            self::RemindersNotSent => 'Reminder not sent',
            self::RemindersReplyRecorded => 'Recorded reply',
            self::RemindersClosed => 'Removed reminder',
            self::RemindersSettingsChanged => 'Changed reminder settings',
            self::GpRequestsCreated => 'Created request',
            self::GpRequestsChanged => 'Changed request',
            self::GpRequestsSent => 'Sent request',
            self::GpRequestsEmailFailed => 'Email failed',
            self::GpRequestsDecisionSaved => 'Saved decision',
            self::GpRequestsDecisionCorrected => 'Corrected decision',
            self::GpRequestsPatientTold => 'Told patient',
            self::OrdersEntered => 'Entered order',
            self::OrdersChanged => 'Changed order',
            self::OrdersDispensingStarted => 'Started dispensing',
            self::OrdersDispensingFinished => 'Finished dispensing',
            self::MedicinesAdded => 'Added medicine',
            self::MedicinesChanged => 'Changed medicine',
            self::InventoryStockAdded => 'Added stock',
            self::InventoryStockTaken => 'Took stock out',
            self::InventoryStockCorrected => 'Corrected stock',
            self::InventoryBatchChanged => 'Changed batch',
            self::InventorySettingsChanged => 'Changed forecast settings',
            self::DeliveriesCreated => 'Created request',
            self::DeliveriesChanged => 'Changed request',
            self::DeliveriesCancelled => 'Cancelled request',
            self::DeliveriesPickedUp => 'Picked up',
            self::DeliveriesDelivered => 'Delivered',
            self::DeliveriesDeliveredToNeighbour => 'Delivered to neighbour',
            self::DeliveriesCancelledByRider => 'Cancelled before pickup',
            self::PackagesPacked => 'Packed order',
            self::PackagesBarcodeChanged => 'Changed barcode',
            self::DeliveryListsCreated => 'Created list',
            self::DeliveryListsDeliveriesAdded => 'Added deliveries',
            self::DeliveryListsDeliveryRemoved => 'Removed delivery',
            self::ScheduleRiderAssigned => 'Assigned rider',
            self::ScheduleRiderChanged => 'Changed rider',
            self::ScheduleRiderRemoved => 'Changed date',
            self::FailedDeliveriesRecorded => 'Recorded failure',
            self::FailedDeliveriesRescheduled => 'Rescheduled',
            self::FailedDeliveriesReturnStarted => 'Started return',
            self::ReturnsBroughtBack => 'Brought back',
            self::ReturnsConfirmed => 'Confirmed return',
            self::RidersAdded => 'Added rider',
            self::RidersChanged => 'Changed rider',
            self::RidersMadeActive => 'Made active',
            self::RidersMadeInactive => 'Marked inactive',
            self::RidersPinReset => 'Reset PIN',
            self::UsersAdded => 'Added user',
            self::UsersInvited => 'Sent invite again',
            self::UsersChanged => 'Changed user',
            self::UsersRoleChanged => 'Changed role',
            self::UsersMadeActive => 'Made active',
            self::UsersMadeInactive => 'Marked inactive',
            self::UsersLoginUnblocked => 'Removed login block',
            self::UsersPermissionsChanged => 'Changed permissions',
            self::SettingsSurgeryAdded => 'Added GP surgery',
            self::SettingsSurgeryChanged => 'Changed GP surgery',
            self::SettingsGpAdded => 'Added GP',
            self::SettingsGpChanged => 'Changed GP',
            self::SettingsMessagesChanged => 'Changed messages to patients',
        };
    }

    /** @return list<self> */
    public static function of(ActivityModule $module): array
    {
        return array_values(array_filter(self::cases(), fn (self $action) => $action->module() === $module));
    }
}

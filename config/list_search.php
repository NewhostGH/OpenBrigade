<?php

use App\Services\ListSearch\Lists\BillableElementList;
use App\Services\ListSearch\Lists\CompanyList;
use App\Services\ListSearch\Lists\ConsumableList;
use App\Services\ListSearch\Lists\DocumentList;
use App\Services\ListSearch\Lists\DocumentTypeList;
use App\Services\ListSearch\Lists\DuesList;
use App\Services\ListSearch\Lists\EquipmentList;
use App\Services\ListSearch\Lists\EventList;
use App\Services\ListSearch\Lists\ExpenseNoteList;
use App\Services\ListSearch\Lists\GalleryList;
use App\Services\ListSearch\Lists\MonitoringLogList;
use App\Services\ListSearch\Lists\OnCallList;
use App\Services\ListSearch\Lists\PersonnelList;
use App\Services\ListSearch\Lists\QualificationList;
use App\Services\ListSearch\Lists\ReplacementList;
use App\Services\ListSearch\Lists\SmsHistoryList;
use App\Services\ListSearch\Lists\UnavailabilityList;
use App\Services\ListSearch\Lists\VehicleList;

// Lists using the list search (UI plan D2): key => ListDefinition class.
// The key appears in /lists/{key}/… URLs and in the stored choices.
return [
    'lists' => [
        'company' => CompanyList::class,
        'billable_element' => BillableElementList::class,
        'consumable' => ConsumableList::class,
        'document' => DocumentList::class,
        'document_type' => DocumentTypeList::class,
        'dues' => DuesList::class,
        'equipment' => EquipmentList::class,
        'event' => EventList::class,
        'expense' => ExpenseNoteList::class,
        'gallery' => GalleryList::class,
        'monitoring_log' => MonitoringLogList::class,
        'on_call' => OnCallList::class,
        'personnel' => PersonnelList::class,
        'qualification' => QualificationList::class,
        'replacement' => ReplacementList::class,
        'sms_history' => SmsHistoryList::class,
        'unavailability' => UnavailabilityList::class,
        'vehicle' => VehicleList::class,
    ],
];

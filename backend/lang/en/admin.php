<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin panel — English copy
    |--------------------------------------------------------------------------
    | Keys mirror ar/admin.php. English values must stay byte-identical to
    | what Filament used to derive hardcoded, so enabling the toggle cannot
    | regress the English UI. See audits/2026-10-08-ux-designer-admin-sidebar-spec.md §6.
    */

    'nav' => [
        'listings' => 'Listings',
        'locations' => 'Locations',
        'leads' => 'Leads',
        'settings' => 'Settings',
    ],

    'nav_items' => [
        'property' => 'Properties',
        'contact' => 'Messages',
        'directorate' => 'Directorates',
        'entrustment' => 'Land offers',
        'governorate' => 'Governorates',
        'newsletter' => 'Subscribers',
        'property_request' => 'Property requests',
        'property_type' => 'Property Types',
        'site_setting' => 'Site settings',
    ],

    'models' => [
        'property' => 'property',
        'properties' => 'properties',
        'contact' => 'message',
        'contacts' => 'messages',
        'directorate' => 'directorate',
        'directorates' => 'directorates',
        'entrustment' => 'land offer',
        'entrustments' => 'land offers',
        'governorate' => 'governorate',
        'governorates' => 'governorates',
        // Newsletter's model labels were 'subscriber'/'subscribers' before
        // the toggle existed — values kept identical, keys stay class-based.
        'newsletter' => 'subscriber',
        'newsletters' => 'subscribers',
        'property_request' => 'property request',
        'property_requests' => 'property requests',
        'property_type' => 'property type',
        'property_types' => 'property types',
        'site_setting' => 'site setting',
        'site_settings' => 'site settings',
    ],

    'band' => [
        'eyebrow' => 'Rand Estate Admin',
        'welcome' => 'Welcome back, :name',
        'tagline' => 'Manage listings, leads and settings from one place.',
    ],

    'stats' => [
        'new_count' => ':count new',
        'listings' => 'Listings',
        'published_count' => ':count published',
        'featured' => 'Featured',
        'featured_desc' => 'shown on the homepage',
        'contacts' => 'Contacts',
        'contacts_desc' => 'enquiries from the site',
        'requests' => 'Property requests',
        'requests_desc' => 'wanted ads from visitors',
        'entrustments' => 'Entrustments',
        'entrustments_desc' => 'management offers',
        'subscribers' => 'Subscribers',
        'subscribers_desc' => 'newsletter list',
    ],

    'table' => [
        'recent' => 'Recent Listings',
        'id' => 'ID',
        'photo' => 'Photo',
        'title' => 'Title',
        'type' => 'Type',
        'governorate' => 'Governorate',
        'price' => 'Price',
        'status' => 'Status',
        'views' => 'Views',
        'published' => 'Published',
        'draft' => 'Draft',
    ],

    'form' => [
        'basic_information' => 'Basic information',
        'location_dls' => 'Location (DLS cadastral)',
        'location_dls_description' => 'Pick the DLS registry step by step — governorate, cadastral district, village, basin, neighborhood — exactly the columns of the xlsx. Saving fills village, basin, neighbourhood and their DLS codes, and derives the site governorate from the DLS governorate. The site directorate stays blank — DLS districts are a different system.',
        'media_visibility' => 'Media and visibility',
        'title' => 'Title',
        'title_en' => 'Title (English)',
        'description' => 'Description',
        'description_en' => 'Description (English)',
        'price' => 'Price',
        'area' => 'Area (m²)',
        'type' => 'Type',
        'dls_governorate' => 'DLS governorate',
        'cadastral_district' => 'Cadastral district',
        'dls_village' => 'DLS village',
        'dls_basin' => 'DLS basin',
        'neighborhood' => 'Neighborhood',
        'plot_number' => 'Plot number',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
        'cover_photo' => 'Cover photo',
        'photos' => 'Photos',
        'published' => 'Published',
        'featured' => 'Featured',
        'helper_neighborhood' => 'Same names repeat inside a basin - the number in parentheses keeps them apart.',
        'helper_plot_number' => 'The only manual entry - plot numbers are not part of the DLS registry file.',
        'helper_coordinates' => 'Exact coordinates (optional) - powers the map on the property detail page.',
        'helper_cover' => 'Used on listing cards. Defaults to the first gallery photo.',
        'helper_unpublished' => 'Unpublished listings stay hidden from the public API.',
        'helper_featured' => 'Featured listings appear on the homepage.',
        'error_incomplete_cascade' => 'Complete the whole DLS cascade, or leave every DLS field empty.',
        'error_no_dls_match' => 'No DLS row matches that combination.',
        'fetch_dls_coordinates' => 'Fetch coordinates from DLS',
        'fetch_dls_incomplete' => 'Fill the DLS reference (village, basin, plot number) first.',
        'fetch_dls_bad_plot' => 'Plot number must be a plain number or X/Y.',
        'fetch_dls_no_match' => 'No DLS parcel matched this reference.',
        'fetch_dls_unconfigured' => 'The DLS coordinate service needs access credentials that are not configured. Enter coordinates manually, or contact the platform team.',
        'fetch_dls_success' => 'Coordinates fetched from DLS.',
    ],

    'locale' => [
        'group' => 'Switch language',
        'switch_en' => 'Switch language to English',
        'switch_ar' => 'Switch language to Arabic',
    ],

    'notifications' => [
        'view' => 'View',
        'new_message' => 'New message',
        'new_subscriber' => 'New subscriber',
        'new_land_offer' => 'New land offer',
        'new_property_request' => 'New property request',
    ],

    'pagination' => [
        'previous' => 'Previous',
        'next' => 'Next',
    ],

    /* Units appended to numeric cells. Kept separate from the column headers
       so a unit can change without touching the label. */
    'units' => [
        'currency' => 'JOD',
        'area' => 'm²',
    ],

    /* Table column headers. Keys are shared across resources — "Name",
       "Type" and "Governorate" appear in several tables. */
    'columns' => [
        'active' => 'Active',
        'added' => 'Added',
        'area' => 'Area',
        'area_from' => 'Area from',
        'area_to' => 'Area to',
        'area_m2' => 'Area (m²)',
        'basin' => 'Basin',
        'details' => 'Details',
        'directorate' => 'Directorate',
        'directorates' => 'Directorates',
        'district' => 'District',
        'email' => 'Email',
        'featured' => 'Featured',
        'governorate' => 'Governorate',
        'key' => 'Key',
        'listings' => 'Listings',
        'location' => 'Location',
        'mark_as_read' => 'Mark as read',
        'message' => 'Message',
        'name' => 'Name',
        'name_ar' => 'Name (Arabic)',
        'name_en' => 'Name (English)',
        'phone' => 'Phone',
        'photo' => 'Photo',
        'plot' => 'Plot',
        'price' => 'Price',
        'price_from' => 'Price from',
        'price_to' => 'Price to',
        'published' => 'Published',
        'received' => 'Received',
        'service' => 'Service',
        'subject' => 'Subject',
        'subscribed' => 'Subscribed',
        'title' => 'Title',
        'type' => 'Type',
        'updated' => 'Updated',
        'value' => 'Value',
        'views' => 'Views',
        'village' => 'Village',
    ],

];

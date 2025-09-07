# Sales & Attendee Reporting

This is a customized dashboard featuring Attendee and Sales reporting for organizations hosting events and selling tickets.  These files are a subset of the main WordPress theme and housed in various directories within the theme.

> **Note:** These theme files are site-specific and not intended for general public use. It is part of my development portfolio and is shared for demonstration purposes only.

## What It Does

The theme files includes:

- PHP templates for kicking off the main reporting features `/event-reports/page-templates/`
- Template parts for handling the display of the Attendee and Sales report tables and dashboard `/event-reports/template-parts/reports/`
- A helper class and Ajax handler for driving the dynamic portions of the application  `/event-reports/includes/`
- Javascript/jQuery listeners that initiate the Ajax calls `/event-reports/js/`
- Javascript/jQuery used handling the filtering and sorting of the Attendee and Sales tables `/event-reports/js/`

## Reporting Screenshots

### Attendees Report
![Alt text](assets/attendee-table.png)

### Sales Report
![Alt text](assets/sales-table.png)

## Development Notes

- Certain references within the code have been obfuscated for client security

## License

This plugin is not licensed for redistribution or commercial use.
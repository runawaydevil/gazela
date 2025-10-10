# Gazela Theme Documentation

## Overview
The Gazela Theme is a custom dark theme for RunawayDevil's Gazela Fork, featuring a Cthulhu-inspired color scheme with modern responsive design.

## Features

### Color Scheme
- **Primary Background**: Dark charcoal (#1a1a1a)
- **Secondary Background**: Deep black (#0f0f0f)
- **Accent Colors**: Forest green (#2d5a27) and mystical gold (#d4af37)
- **Text Colors**: Light gray (#e0e0e0) with muted variants

### Custom Header
- Responsive header with Gazela logo
- Mobile-friendly navigation with toggle menu
- Smooth animations and hover effects
- Accessibility features (focus indicators, reduced motion support)

### Responsive Design
- **Desktop**: Full header layout with horizontal navigation
- **Tablet** (≤1023px): Adjusted font sizes and spacing
- **Mobile** (≤767px): Stacked layout with collapsible navigation

## Installation

### New Installations
The Gazela Theme is included in the initial database schema and will be automatically installed as the default theme when you set up a new Gazela instance:

```bash
make migrate
```

### Existing Installations
For existing installations that need to add the Gazela Theme, you'll need to manually add it to your database. The theme definition should be added to the stylesheets table with `Default = '1'` and `theme = 'dark'`.

## File Structure

```
public/static/styles/gazela_theme/
├── style.css                 # Main theme stylesheet
└── style.css.map            # Source map (if using Sass)

templates/index/
└── page-header.twig         # Modified header template with Gazela branding

misc/my-migrations/
└── 20180104060449_tables.php    # Initial schema with Gazela Theme as default
```

## Customization

### CSS Variables
The theme uses CSS custom properties for easy customization:

```css
:root {
    --bg-primary: #1a1a1a;
    --bg-secondary: #0f0f0f;
    --accent-gold: #d4af37;
    --accent-green: #4a6741;
    /* ... more variables */
}
```

### Logo Replacement
To replace the Gazela logo:
1. Place your logo in `public/static/assets/`
2. Update the image path in `templates/index/page-header.twig`
3. Adjust the CSS sizing in `.gazela-logo` class

## Browser Support
- Modern browsers with CSS Grid and Flexbox support
- CSS custom properties (variables) support
- Media queries for responsive design

## Accessibility Features
- High contrast mode support
- Reduced motion preferences
- Keyboard navigation support
- ARIA-compliant focus indicators
- Semantic HTML structure

## Performance
- Optimized CSS with minimal redundancy
- Efficient animations using transform and opacity
- Responsive images with proper sizing
- Minimal JavaScript for mobile navigation

## Troubleshooting

### Logo Not Displaying
- Check that `public/static/assets/gazela-nobk.png` exists
- Verify the STATIC_SERVER constant is properly configured
- Clear browser cache and Twig cache

### Theme Not Applied
- Ensure the migration ran successfully
- Check that users have the correct stylesheet_id in the database
- Verify the theme files are in the correct directory

### Mobile Navigation Issues
- Check that JavaScript is enabled
- Verify the mobile toggle button is visible on small screens
- Test the responsive breakpoints

## Development

### Making Changes
1. Edit `public/static/styles/gazela_theme/style.css`
2. Test across different screen sizes
3. Clear Twig cache: `make twig-flush`
4. Refresh the browser

### Adding New Components
Follow the existing CSS structure:
- Use CSS custom properties for colors
- Include responsive breakpoints
- Add accessibility features
- Test with reduced motion preferences

## Support
For issues or questions about the Gazela Theme, please refer to the main Gazela project documentation or create an issue in the project repository.
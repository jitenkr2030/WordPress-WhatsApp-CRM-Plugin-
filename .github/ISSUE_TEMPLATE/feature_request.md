name: Feature Request
description: Suggest an idea for this project
title: "[FEATURE]: "
labels: ["enhancement"]
body:
  - type: markdown
    attributes:
      value: |
        Thanks for suggesting a new feature! Please provide as much detail as possible.

  - type: textarea
    id: problem
    attributes:
      label: Problem Description
      description: Is your feature request related to a problem? Please describe.
      placeholder: Describe the problem or limitation...

  - type: textarea
    id: solution
    attributes:
      label: Proposed Solution
      description: What would you like to see implemented?
      placeholder: Describe your proposed solution...
    validations:
      required: true

  - type: textarea
    id: alternatives
    attributes:
      label: Alternatives Considered
      description: Have you considered any alternative solutions or workarounds?
      placeholder: Describe alternatives...

  - type: textarea
    id: use_case
    attributes:
      label: Use Case
      description: How would this feature help you or others?
      placeholder: Describe the use case and benefits...

  - type: dropdown
    id: priority
    attributes:
      label: Priority
      description: How important is this feature to you?
      options:
        - Low - Nice to have
        - Medium - Would be helpful
        - High - Really need this
        - Critical - Blocking issue
    validations:
      required: true

  - type: dropdown
    id: category
    attributes:
      label: Feature Category
      description: What category does this feature belong to?
      options:
        - WhatsApp Integration
        - Lead Management
        - CRM Dashboard
        - Automation
        - WooCommerce Integration
        - User Interface
        - Performance
        - Security
        - Documentation
        - Other
    validations:
      required: true

  - type: textarea
    id: additional
    attributes:
      label: Additional Information
      description: Any additional information, mockups, or examples

  - type: checkboxes
    id: terms
    attributes:
      label: Confirmation
      description: By submitting this feature request, you confirm the following
      options:
        - label: I have searched existing issues for this feature
          required: true
        - label: I understand this is a volunteer-driven project
          required: true
        - label: I am willing to help implement this feature
          required: false
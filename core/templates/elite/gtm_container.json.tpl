{
  "exportFormatVersion": 2,
  "exportTime": "{{GENERATED_AT}}",
  "containerVersion": {
    "name": "Standard Tracking Template",
    "container": {
      "publicId": "{{GTM_ID}}",
      "usageContext": ["WEB"]
    },
    "variable": [
      {
        "variableId": "1",
        "name": "DLV - ecommerce.transaction_id",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "ecommerce.transaction_id" }
        ]
      },
      {
        "variableId": "2",
        "name": "DLV - ecommerce.value",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "ecommerce.value" }
        ]
      },
      {
        "variableId": "3",
        "name": "DLV - ecommerce.currency",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "ecommerce.currency" }
        ]
      },
      {
        "variableId": "4",
        "name": "DLV - ecommerce.items",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "ecommerce.items" }
        ]
      },
      {
        "variableId": "5",
        "name": "DLV - currency",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "currency" }
        ]
      },
      {
        "variableId": "6",
        "name": "DLV - sessionId",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "sessionId" }
        ]
      },
      {
        "variableId": "7",
        "name": "DLV - pageType",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "pageType" }
        ]
      },
      {
        "variableId": "8",
        "name": "DLV - deviceType",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "deviceType" }
        ]
      },
      {
        "variableId": "9",
        "name": "DLV - utm_source",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "utm_source" }
        ]
      },
      {
        "variableId": "10",
        "name": "DLV - utm_medium",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "utm_medium" }
        ]
      },
      {
        "variableId": "11",
        "name": "DLV - utm_campaign",
        "type": "v",
        "parameter": [
          { "type": "TEMPLATE", "key": "name", "value": "utm_campaign" }
        ]
      }
    ],
    "trigger": [
      {
        "triggerId": "1",
        "name": "All Pages",
        "type": "PAGEVIEW"
      },
      {
        "triggerId": "2",
        "name": "Event - Purchase",
        "type": "CUSTOM_EVENT",
        "customEventFilter": [
          {
            "type": "EQUALS",
            "parameter": [
              { "type": "TEMPLATE", "key": "arg0", "value": "{{_event}}" },
              { "type": "TEMPLATE", "key": "arg1", "value": "purchase" }
            ]
          }
        ]
      }
    ],
    "tag": [
      {
        "tagId": "1",
        "name": "GA4 - Configuration",
        "type": "gaawe",
        "parameter": [
          { "type": "TEMPLATE", "key": "measurementIdOverride", "value": "{{GA4_MEASUREMENT_ID}}" },
          { "type": "TEMPLATE", "key": "measurementId", "value": "{{GA4_MEASUREMENT_ID}}" },
          { "type": "TEMPLATE", "key": "eventName", "value": "page_view" },
          { "type": "BOOLEAN", "key": "sendPageView", "value": "true" }
        ],
        "firingTriggerId": ["1"]
      },
      {
        "tagId": "3",
        "name": "Facebook - Base Pixel",
        "type": "html",
        "parameter": [
          {
            "type": "TEMPLATE",
            "key": "html",
            "value": "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');\nfbq('init','{{PIXEL_ID}}');\nfbq('track','PageView');</script>\n<noscript><img height='1' width='1' style='display:none' src='https://www.facebook.com/tr?id={{PIXEL_ID}}&ev=PageView&noscript=1'/></noscript>"
          }
        ],
        "firingTriggerId": ["1"]
      },
      {
        "tagId": "4",
        "name": "GA4 - Purchase Event",
        "type": "gaawe",
        "parameter": [
          { "type": "TEMPLATE", "key": "measurementIdOverride", "value": "{{GA4_MEASUREMENT_ID}}" },
          { "type": "TEMPLATE", "key": "measurementId", "value": "{{GA4_MEASUREMENT_ID}}" },
          { "type": "TEMPLATE", "key": "eventName", "value": "purchase" },
          {
            "type": "LIST",
            "key": "eventParameters",
            "list": [
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "transaction_id" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - ecommerce.transaction_id}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "value" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - ecommerce.value}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "currency" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - ecommerce.currency}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "items" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - ecommerce.items}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "session_id" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - sessionId}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "page_type" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - pageType}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "device_type" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - deviceType}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "utm_source" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - utm_source}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "utm_medium" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - utm_medium}}" }
                ]
              },
              {
                "type": "MAP",
                "map": [
                  { "type": "TEMPLATE", "key": "name", "value": "utm_campaign" },
                  { "type": "TEMPLATE", "key": "value", "value": "{{DLV - utm_campaign}}" }
                ]
              }
            ]
          }
        ],
        "firingTriggerId": ["2"]
      },
      {
        "tagId": "6",
        "name": "Facebook - Purchase Event",
        "type": "html",
        "parameter": [
          {
            "type": "TEMPLATE",
            "key": "html",
            "value": "<script>fbq('track','Purchase',{ value: {{DLV - ecommerce.value}}, currency: '{{DLV - ecommerce.currency}}', session_id: '{{DLV - sessionId}}', utm_source: '{{DLV - utm_source}}', utm_medium: '{{DLV - utm_medium}}', utm_campaign: '{{DLV - utm_campaign}}' },{ eventID: '{{DLV - ecommerce.transaction_id}}' });</script>"
          }
        ],
        "firingTriggerId": ["2"]
      }
    ]
  }
}

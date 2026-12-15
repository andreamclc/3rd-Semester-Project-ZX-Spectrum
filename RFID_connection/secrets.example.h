#pragma once
// do not commit this file  yes i will commit
#define WIFI_SSID     "claudiu" // my hotspot for free internet 
#define WIFI_PASSWORD "abc12345"
// LAN IP of the computer running Docker (not 127.0.0.1) run ipconfig in cmd
#define API_URL       "http://replace with ip:8080/api/rfid/tap"
#define TOGGLE_URL    "http://replace with ip:8080/api/rfid/toggle"
// from: docker compose exec app php artisan desks:token 1 (databse fresh deletes these so keep in mind)
#define DESK_TOKEN    "32d3e8dccb80c08d8671dc53e2276c377cb36f5563d9dee9dd40fe59ff4c1b7f"

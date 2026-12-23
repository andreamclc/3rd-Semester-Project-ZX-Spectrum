#pragma once
#include <string>
#include <cstdint>

// Declares a function that performs the HTTP GET request and returns the response string
std::string make_http_get_request(const char* server_ip, uint16_t port, const char* path);
bool initialize_wifi();
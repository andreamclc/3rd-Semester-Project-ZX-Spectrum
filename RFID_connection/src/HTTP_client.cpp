#include "http_client.h"
#include <stdio.h>
#include <string.h>
#include "pico/cyw43_arch.h"
#include "lwip/pbuf.h"
#include "lwip/tcp.h"
#include <SPI.h>
#include <WiFi.h>
#include "config.h"


// Context structure to store response data and completion status across callbacks
typedef struct {
    std::string response_data;
    bool complete;
    const char* path;
} http_context_t;

static err_t http_recv_callback(void *arg, struct tcp_pcb *tpcb, struct pbuf *p, err_t err) {
    http_context_t *ctx = (http_context_t *)arg;
    
    if (p == nullptr) {
        // Server closed the connection, meaning response transmission is complete
        ctx->complete = true;
        tcp_close(tpcb);
        return ERR_OK;
    }

    // Append incoming data chunks to our string buffer
    ctx->response_data.append((char *)p->payload, p->len);

    tcp_recved(tpcb, p->tot_len);
    pbuf_free(p);
    return ERR_OK;
}

// Add this error callback function
static void http_err_callback(void *arg, err_t err) {
    Serial.print("TCP Error occurred: ");
    Serial.println(err);
    http_context_t *ctx = (http_context_t *)arg;
    if (ctx) {
        ctx->complete = true; // Unlocks the while loop
    }
}


static err_t http_connected_callback(void *arg, struct tcp_pcb *tpcb, err_t err) {
    Serial.println("Entered http_connected_callback");
    if (err != ERR_OK) {
        http_context_t *ctx = (http_context_t *)arg;
        ctx->complete = true;
        tcp_close(tpcb);
        return err;
    }
    Serial.println("end of err != ERR_OK");

    http_context_t *ctx = (http_context_t *)arg;
    Serial.println("http_context_t");

    // Send the HTTP GET request using the passed path
    Serial.println("Creating req.");
    char request[256];
    snprintf(request, sizeof(request), 
        "GET %s HTTP/1.1\r\n"
        "Host: %s:%d\r\n"
        "Connection: close\r\n\r\n", 
        ctx->path, SERVER_IP, SERVER_PORT);
    Serial.println("Created req.");

    Serial.println("Writing.");
    tcp_write(tpcb, request, strlen(request), TCP_WRITE_FLAG_COPY);
    Serial.println("Written. Outputting.");
    tcp_output(tpcb);
    Serial.println("Outputted.");
    return ERR_OK;
}


bool initialize_wifi() {
    Serial.println("Connecting to WiFi...");
    int conn_try = 0;
    
    while (WiFi.status() != WL_CONNECTED && conn_try < 3) {
        // Set station mode
        WiFi.mode(WIFI_STA);
        WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

        // Wait up to 15 seconds for connection
        int attempts = 0;
        while (WiFi.status() != WL_CONNECTED && attempts < 60) {
            delay(500);
            Serial.print(".");
            attempts++;
        }
        Serial.println();

        conn_try++;
    }

    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("Failed to connect to Wi-Fi (Timeout or Wrong Credentials).");
        Serial.println(WiFi.status());
        return false;
    }
    
    Serial.println("Connected to Wi-Fi successfully!");
    return true;
}


std::string make_http_get_request(const char* server_ip, uint16_t port, const char* path) {
    http_context_t ctx;
    ctx.complete = false;
    ctx.path = path;
    Serial.println("Starting http req.");

    struct tcp_pcb *pcb = tcp_new();
    if (!pcb) {
        Serial.println("!pcb, returning ''.");
        return "";
    }

    ip_addr_t server_addr;
    ip4addr_aton(server_ip, &server_addr);
    Serial.println("IP addr");

    tcp_arg(pcb, &ctx);
    tcp_recv(pcb, http_recv_callback);
    tcp_err(pcb, http_err_callback);
    Serial.println("TCP.");

    if (tcp_connect(pcb, &server_addr, port, http_connected_callback) != ERR_OK) {
        tcp_close(pcb);
        Serial.println("tcp connect ERR, returning ''.");
        Serial.println(tcp_connect(pcb, &server_addr, port, http_connected_callback));
        return "";
    }

    // Poll the lwIP stack in the background until the full response is received
    Serial.println("ctx");
    while (!ctx.complete) {
        cyw43_arch_poll();
        sleep_ms(10);
    }
    Serial.println("ctx complete.");

    return ctx.response_data;
}
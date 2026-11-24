#include "http_client.h"
#include <stdio.h>
#include <string.h>
#include "pico/cyw43_arch.h"
#include "lwip/pbuf.h"
#include "lwip/tcp.h"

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

static err_t http_connected_callback(void *arg, struct tcp_pcb *tpcb, err_t err) {
    if (err != ERR_OK) {
        http_context_t *ctx = (http_context_t *)arg;
        ctx->complete = true;
        tcp_close(tpcb);
        return err;
    }

    http_context_t *ctx = (http_context_t *)arg;

    // Send the HTTP GET request using the passed path
    char request[256];
    snprintf(request, sizeof(request), 
        "GET %s HTTP/1.1\r\n"
        "Host: laravel-server\r\n"
        "Connection: close\r\n\r\n", 
        ctx->path);

    tcp_write(tpcb, request, strlen(request), TCP_WRITE_FLAG_COPY);
    tcp_output(tpcb);
    return ERR_OK;
}

std::string make_http_get_request(const char* server_ip, uint16_t port, const char* path) {
    http_context_t ctx;
    ctx.complete = false;
    ctx.path = path;

    struct tcp_pcb *pcb = tcp_new();
    if (!pcb) {
        return "";
    }

    ip_addr_t server_addr;
    ip4addr_aton(server_ip, &server_addr);

    tcp_arg(pcb, &ctx);
    tcp_recv(pcb, http_recv_callback);

    if (tcp_connect(pcb, &server_addr, port, http_connected_callback) != ERR_OK) {
        tcp_close(pcb);
        return "";
    }

    // Poll the lwIP stack in the background until the full response is received
    while (!ctx.complete) {
        cyw43_arch_poll();
        sleep_ms(10);
    }

    return ctx.response_data;
}
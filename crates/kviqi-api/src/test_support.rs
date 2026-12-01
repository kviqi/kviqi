//! A fake HTTP server on `127.0.0.1` for testing the API client, built on std only.

#![allow(clippy::unwrap_used, clippy::expect_used)]

use std::io::{BufRead, BufReader, Read, Write};
use std::net::TcpListener;
use std::sync::mpsc::{self, Receiver};
use std::thread;

use std::time::Duration;

use crate::Client;

/// One request the fake server received.
#[derive(Debug)]
pub struct Received {
    pub method: String,
    pub path: String,
    pub headers: Vec<(String, String)>,
    pub body: String,
}

impl Received {
    pub fn header(&self, name: &str) -> Option<&str> {
        self.headers
            .iter()
            .find(|(key, _)| key.eq_ignore_ascii_case(name))
            .map(|(_, value)| value.as_str())
    }

    pub fn json(&self) -> serde_json::Value {
        serde_json::from_str(&self.body).expect("request body is JSON")
    }
}

/// Serves `responses` in order, one per connection, and reports each request.
pub fn fake_server(responses: Vec<(u16, &str)>) -> (Client, Receiver<Received>) {
    fake_server_with_headers(
        responses
            .into_iter()
            .map(|(status, body)| (status, "", body))
            .collect(),
    )
}

/// Like [`fake_server`], with extra response headers (`"Location: /x\r\n"`).
pub fn fake_server_with_headers(responses: Vec<(u16, &str, &str)>) -> (Client, Receiver<Received>) {
    let responses: Vec<(u16, String, String)> = responses
        .into_iter()
        .map(|(status, headers, body)| (status, headers.to_string(), body.to_string()))
        .collect();
    let listener = TcpListener::bind("127.0.0.1:0").expect("bind fake server");
    let address = listener.local_addr().expect("fake server address");
    let (sender, receiver) = mpsc::channel();

    thread::spawn(move || {
        for (status, extra_headers, body) in responses {
            let (stream, _) = listener.accept().expect("accept");
            let mut reader = BufReader::new(stream);

            let mut request_line = String::new();
            reader.read_line(&mut request_line).expect("request line");
            let mut parts = request_line.split_whitespace();
            let method = parts.next().unwrap_or_default().to_string();
            let path = parts.next().unwrap_or_default().to_string();

            let mut headers = Vec::new();
            loop {
                let mut line = String::new();
                reader.read_line(&mut line).expect("header line");
                let line = line.trim_end();
                if line.is_empty() {
                    break;
                }
                if let Some((key, value)) = line.split_once(':') {
                    headers.push((key.trim().to_string(), value.trim().to_string()));
                }
            }

            let length = headers
                .iter()
                .find(|(key, _)| key.eq_ignore_ascii_case("content-length"))
                .and_then(|(_, value)| value.parse::<usize>().ok())
                .unwrap_or(0);
            let mut request_body = vec![0; length];
            reader.read_exact(&mut request_body).expect("request body");

            let _ = sender.send(Received {
                method,
                path,
                headers,
                body: String::from_utf8(request_body).expect("utf-8 body"),
            });

            let mut stream = reader.into_inner();
            write!(
                stream,
                "HTTP/1.1 {status} Fake\r\nContent-Type: application/json\r\n{extra_headers}Content-Length: {}\r\nConnection: close\r\n\r\n{body}",
                body.len()
            )
            .expect("write response");
        }
    });

    (
        Client::new(
            &format!("http://{address}/"),
            "kviqi-test",
            Duration::from_secs(10),
        ),
        receiver,
    )
}

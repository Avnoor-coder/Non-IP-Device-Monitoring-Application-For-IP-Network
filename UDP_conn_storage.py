import socket
import time
import mysql.connector


class CiscoSerialUdp:
    def _init_(self, moxa_ip='192.168.127.254', moxa_port=4001, local_port=1025, timeout=3):
        self.moxa_ip = moxa_ip
        self.moxa_port = moxa_port
        self.local_port = local_port

        # Create and bind UDP socket
        self.sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        self.sock.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
        self.sock.bind(('', self.local_port))
        self.sock.settimeout(timeout)

    def send_multi_cmd(self, commands: list, wait_time=1.5) -> str:
        combined = '\r'.join(commands) + '\r'                        #carriage 'r' expected by cisco router 
        print(f"[debug] Sending commands:")
        for cmd in commands:
            print(f"  {repr(cmd)}")

        try:
            self.sock.sendto(combined.encode('ascii'), (self.moxa_ip, self.moxa_port)) #expects info in ascii form
        except socket.error as e:
            print(f"[ERROR] Failed to send data: {e}")
            return ""

        time.sleep(wait_time)

        response_data = []
        start = time.time()
        while True:
            try:
                response, _ = self.sock.recvfrom(4096)
                response_data.append(response.decode(errors='ignore'))
            except socket.timeout:
                break
            if time.time() - start > 5:  #failsafe
                break

        full_response = ''.join(response_data)
        print(f"[response]\n{full_response.strip()}") 
        return full_response

    def parse_and_store(self, full_response):  #from all info extracting useful info
        ios_software = ''
        uptime = ''
        interfaces = []

        lines = full_response.splitlines()  #response linewise

        for line in lines:
            if line.startswith('Cisco IOS Software'):
                ios_software = line.strip()
            elif ' uptime is ' in line:
                uptime = line.strip().split(' uptime is ')[-1]   #strip removes leading trailing places
                                                                 #then split using string up time and -1 get last part after split
        collecting = False
        for line in lines:
            if line.strip().startswith('Interface'):
                collecting = True
                continue
            if collecting:
                if line.strip() == '' or 'cisco_router' in line:
                    break
                parts = line.split()       line split to token words based on empty spaces
                if len(parts) >= 6:
                    interface = parts[0]
                    ip_address = parts[1]
                    protocol = parts[-1]
                    interfaces.append((interface, ip_address, protocol))

        print("[INFO] Parsed IOS Software:", ios_software)
        print("[INFO] Parsed Uptime:", uptime)
        print("[INFO] Parsed Interfaces:")
        for intf in interfaces:
            print(" ", intf)

        self.insert_into_mariadb(ios_software, uptime, interfaces)

    def insert_into_mariadb(self, ios, uptime, interfaces):
        try:
            conn = mysql.connector.connect(
                host="localhost",
                user="root",        
                password="user_123",
                database="ciscologs"       
            )
            cursor = conn.cursor()
            print(f"[debug] database connected ")

            for interface, ip, proto in interfaces:
                cursor.execute("""
                    INSERT INTO command_logs (ios_software, uptime, interface_name, ip_address, protocol, scanned_at)
                    VALUES (%s, %s, %s, %s, %s, NOW())  
                """, (ios, uptime, interface, ip, proto))  #%s avoid sql injection and var type error and all

            conn.commit()
            print("[INFO] Data inserted into MariaDB.")

        except mysql.connector.Error as err:
            print("[ERROR] MariaDB error:", err)
        finally:
            if conn.is_connected():
                cursor.close()
                conn.close()

    def interact_seq(self):
        print("[INFO] Sending multiple commands together...")

        cmds = [
            "",  # wake up
            "terminal length 0",
            "show version",
            "show ip interface brief"
        ]

        full_response = self.send_multi_cmd(cmds, wait_time=2)  #calls fn send_multi_cmd
        if full_response:
            self.parse_and_store(full_response)  #if full response not empty calls another fn parse and store 
                                                #after storing auto calls sql conn to insert dta inside this fn and defines outside
    def close(self):
        self.sock.close()


if _name_ == "_main_":
    print("[debug] Script started")
    client = CiscoSerialUdp()
    try:
        client.interact_seq()
    except KeyboardInterrupt:
        print("\n[INFO] Interrupted by user.")
    finally:
        client.close()
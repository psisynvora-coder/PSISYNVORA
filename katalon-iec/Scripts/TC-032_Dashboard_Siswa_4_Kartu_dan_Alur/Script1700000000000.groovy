import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/heading_Sapaan_Siswa'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/kartu_Status_Pendaftaran'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/kartu_Posisi_Antrean'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/kartu_Kelompok_Kelas'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/kartu_Konfirmasi_Keikutsertaan'))
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_Dashboard/section_Alur_Pendaftaran'))
WebUI.closeBrowser()
